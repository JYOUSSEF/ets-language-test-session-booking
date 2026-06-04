'use client';

import { useState, useEffect, useCallback, useRef, Suspense } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import Navbar from '@/components/Navbar';
import TableSkeleton from '@/components/TableSkeleton';
import {
  getSessions,
  getReservations,
  createReservation,
  Session,
  Reservation,
  PaginatedSessions
} from '@/lib/api';
import { useAuth } from '@/hooks/useAuth';
import { useToast } from '@/context/ToastContext';
import { extractErrorMessage } from '@/lib/apiError';

const POLL_INTERVAL = 30_000;

function seatBadge(available: number, total: number) {
  if (total === 0) {
    return { bg: '#f1f5f9', color: '#94a3b8', label: '—' };
  }
  const booked = total - available;
  const ratio = available / total;
  if (available === 0) {
    return { bg: '#fee2e2', color: '#b91c1c', label: `${booked}/${total}` };
  }
  if (ratio <= 0.2) {
    return { bg: '#fce7f3', color: '#be185d', label: `${booked}/${total}` };
  }
  if (ratio <= 0.5) {
    return { bg: '#ffedd5', color: '#c2410c', label: `${booked}/${total}` };
  }
  return { bg: '#dcfce7', color: '#15803d', label: `${booked}/${total}` };
}

function SessionsContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const { ready } = useAuth(true);
  const { addToast } = useToast();

  const initialPage = Math.max(1, parseInt(searchParams.get('page') ?? '1', 10));
  const [page, setPage] = useState(initialPage);
  const [sessionsData, setSessionsData] = useState<PaginatedSessions | null>(null);
  const [bookedIds, setBookedIds] = useState<Set<string>>(new Set());
  const [loading, setLoading] = useState(true);
  const [actionId, setActionId] = useState<string | null>(null);
  const abortRef = useRef<AbortController | null>(null);

  const updatePage = useCallback((targetPage: number) => {
    setPage(targetPage);
    router.replace(`/sessions?page=${targetPage}`, { scroll: false });
  }, [router]);

  const load = useCallback(async (targetPage: number, silent = false) => {
    // Cancel previous in-flight request
    abortRef.current?.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (!silent) setLoading(true);
    try {
      const [sessRes, resRes] = await Promise.all([
        getSessions(targetPage, 10),
        getReservations(),
      ]);
      if (controller.signal.aborted) return;

      const ids = new Set<string>();
      const reservations: Reservation[] = resRes.data?.data ?? [];
      reservations.forEach((reservationItem) => {
        if (reservationItem.session?.id) {
          ids.add(reservationItem.session.id);
        }
      });
      setBookedIds(ids);

      const sessions: Session[] = sessRes.data?.data ?? [];
      setSessionsData({
        ...sessRes.data,
        data: sessions.filter((sessionItem) => !ids.has(sessionItem.id))
      });
    } catch (err: unknown) {
      if (err instanceof Error && err.name === 'CanceledError') return;
      if (!silent) addToast('Impossible de charger les sessions', 'error');
    } finally {
      if (!controller.signal.aborted && !silent) setLoading(false);
    }
  }, [addToast]);

  // Initial load
  useEffect(() => {
    if (ready) load(page);
    return () => abortRef.current?.abort();
  }, [ready, page, load]);

  useEffect(() => {
    if (!ready) return;
    const intervalId = setInterval(() => load(page, true), POLL_INTERVAL);
    return () => clearInterval(intervalId);
  }, [ready, page, load]);

  const handleBook = async (session: Session) => {
    setActionId(session.id);
    try {
      await createReservation(session.id);
      // Optimistic update - remove session from local state
      setSessionsData(prev => {
        if (!prev) return prev;
        return {
          ...prev,
          data: prev.data.filter(sessionItem => sessionItem.id !== session.id)
        };
      });
      addToast(`Session "${session.language}" réservée avec succès !`, 'success');
    } catch (err: unknown) {
      addToast(extractErrorMessage(err, 'Erreur lors de la réservation'), 'error');
    } finally {
      setActionId(null);
    }
  };

  if (!ready) return null;

  const now = new Date();
  now.setHours(0, 0, 0, 0);
  const isPast = (sessionItem: Session) => {
    const dateObj = new Date(sessionItem.date);
    dateObj.setHours(0, 0, 0, 0);
    return dateObj < now;
  };
  const pagination = sessionsData?.pagination;

  return (
    <div className="page">
      <Navbar />
      <div className="container" style={{ paddingTop: '2rem' }}>
        <div className="page-header">
          <h1 className="page-title">Sessions de tests</h1>
        </div>

        {loading ? (
          <TableSkeleton columns={7} rows={5} />
        ) : !sessionsData?.data.length ? (
          <div className="card" style={{
            textAlign: 'center',
            color: 'var(--text-muted)',
            padding: '3rem'
          }}>
            Toutes les sessions disponibles ont été réservées,
            ou aucune session n'est ouverte.
          </div>
        ) : (
          <>
            <div className="card table-wrap">
              <table>
                <thead>
                  <tr>
                    <th>Langue</th>
                    <th>Date</th>
                    <th>Heure</th>
                    <th>Lieu</th>
                    <th>Inscrits</th>
                    <th>Statut</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  {sessionsData.data.map((session) => {
                    const past = isPast(session);
                    const full = session.availableSeats === 0;
                    const canBook = !past && !full;
                    const badge = seatBadge(
                      session.availableSeats,
                      session.totalSeats
                    );
                    return (
                      <tr key={session.id} style={{ opacity: past ? 0.5 : 1 }}>
                        <td data-label="Langue">
                          <strong>{session.language}</strong>
                        </td>
                        <td data-label="Date">
                          {new Date(session.date).toLocaleDateString('fr-FR')}
                        </td>
                        <td data-label="Heure">{session.time}</td>
                        <td data-label="Lieu">{session.location}</td>
                        <td data-label="Inscrits">
                          {past ? (
                            <span
                              className="badge"
                              style={{
                                background: '#f1f5f9',
                                color: '#94a3b8'
                              }}
                            >
                              —
                            </span>
                          ) : (
                            <span
                              className="badge"
                              style={{ background: badge.bg, color: badge.color }}
                            >
                              {badge.label}
                            </span>
                          )}
                        </td>
                        <td data-label="Statut">
                          {past ? (
                            <span
                              className="badge"
                              style={{
                                background: '#f1f5f9',
                                color: '#94a3b8'
                              }}
                            >
                              Passée
                            </span>
                          ) : full ? (
                            <span className="badge badge-red">Complet</span>
                          ) : (
                            <span className="badge badge-green">Ouverte</span>
                          )}
                        </td>
                        <td data-label="Action">
                          {past ? (
                            <span
                              style={{
                                fontSize: '0.8rem',
                                color: 'var(--text-muted)'
                              }}
                            >
                              —
                            </span>
                          ) : (
                            <button
                              className="btn btn-primary btn-sm"
                              onClick={() => handleBook(session)}
                              disabled={!canBook || actionId === session.id}
                            >
                              {actionId === session.id ? '…' : 'Réserver'}
                            </button>
                          )}
                        </td>
                      </tr>
                    );
                  })}
                </tbody>
              </table>
            </div>

            {pagination && pagination.totalPages > 1 && (
              <div className="pagination">
                <button
                  className="page-btn"
                  disabled={page === 1}
                  onClick={() => updatePage(page - 1)}
                >
                  ‹ Précédent
                </button>
                {Array.from(
                  { length: pagination.totalPages },
                  (_, index) => index + 1
                ).map(pageNumber => (
                  <button
                    key={pageNumber}
                    className={`page-btn ${pageNumber === page ? 'active' : ''}`}
                    onClick={() => updatePage(pageNumber)}
                  >
                    {pageNumber}
                  </button>
                ))}
                <button
                  className="page-btn"
                  disabled={page === pagination.totalPages}
                  onClick={() => updatePage(page + 1)}
                >
                  Suivant ›
                </button>
              </div>
            )}
          </>
        )}
      </div>
    </div>
  );
}

export default function SessionsPage() {
  return (
    <Suspense fallback={<div className="spinner" style={{ marginTop: '4rem' }} />}>
      <SessionsContent />
    </Suspense>
  );
}