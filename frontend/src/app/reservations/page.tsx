'use client';

import { useState, useEffect, useCallback, useRef, Suspense } from 'react';
import { useRouter, useSearchParams } from 'next/navigation';
import Navbar from '@/components/Navbar';
import TableSkeleton from '@/components/TableSkeleton';
import ConfirmModal from '@/components/ConfirmModal';
import {
  getReservations,
  cancelReservation,
  Reservation,
  PaginatedReservations
} from '@/lib/api';
import { useAuth } from '@/hooks/useAuth';
import { useToast } from '@/context/ToastContext';
import { extractErrorMessage } from '@/lib/apiError';

const POLL_INTERVAL = 30_000;

function ReservationsContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const { ready } = useAuth(true);
  const { addToast } = useToast();

  const initialPage = Math.max(1, parseInt(searchParams.get('page') ?? '1', 10));
  const [page, setPage] = useState(initialPage);
  const [data, setData] = useState<PaginatedReservations | null>(null);
  const [loading, setLoading] = useState(true);
  const [cancellingId, setCancellingId] = useState<string | null>(null);
  const [confirmTarget, setConfirmTarget] = useState<Reservation | null>(null);
  const abortRef = useRef<AbortController | null>(null);

  const updatePage = useCallback((targetPage: number) => {
    setPage(targetPage);
    router.replace(`/reservations?page=${targetPage}`, { scroll: false });
  }, [router]);

  const load = useCallback(async (targetPage: number, silent = false) => {
    abortRef.current?.abort();
    const controller = new AbortController();
    abortRef.current = controller;

    if (!silent) setLoading(true);
    try {
      const res = await getReservations(targetPage, 10);
      if (controller.signal.aborted) return;
      setData(res.data);
    } catch (err: unknown) {
      // Ignore cancellation errors - they're expected when navigating quickly
      if (err instanceof Error && err.name === 'CanceledError') return;
      if (!silent) addToast('Impossible de charger les réservations', 'error');
    } finally {
      if (!controller.signal.aborted && !silent) setLoading(false);
    }
  }, [addToast]);

  useEffect(() => {
    if (ready) load(page);
    return () => abortRef.current?.abort();
  }, [ready, page, load]);

  // Silent background polling for real-time updates
  useEffect(() => {
    if (!ready) return;
    const intervalId = setInterval(() => load(page, true), POLL_INTERVAL);
    return () => clearInterval(intervalId);
  }, [ready, page, load]);

  const handleCancelConfirmed = async () => {
    if (!confirmTarget) return;
    const reservation = confirmTarget;
    setConfirmTarget(null);
    setCancellingId(reservation.id);

    try {
      await cancelReservation(reservation.id);
      // Remove from current page instantly with optimistic update
      setData(prev => {
        if (!prev) return prev;
        const filteredReservations = prev.data.filter(
          reservationItem => reservationItem.id !== reservation.id
        );
        const newTotal = prev.pagination.total - 1;
        const newTotalPages = Math.ceil(newTotal / prev.pagination.limit);
        return {
          data: filteredReservations,
          pagination: {
            ...prev.pagination,
            total: newTotal,
            totalPages: Math.max(1, newTotalPages),
          },
        };
      });
      addToast('Réservation annulée avec succès', 'success');
    } catch (err: unknown) {
      addToast(extractErrorMessage(err, "Erreur lors de l'annulation"), 'error');
    } finally {
      setCancellingId(null);
    }
  };

  if (!ready) return null;

  const pagination = data?.pagination;

  // Modal message with proper line width
  const modalMessage = confirmTarget?.session?.language
    ? `Annuler la réservation pour "${confirmTarget.session.language}" ?`
    : 'Annuler la réservation pour "cette session" ?';

  return (
    <div className="page">
      <Navbar />
      <div className="container" style={{ paddingTop: '2rem' }}>
        <div className="page-header">
          <h1 className="page-title">Mes réservations</h1>
          {pagination && (
            <span style={{ fontSize: '0.875rem', color: 'var(--text-muted)' }}>
              {pagination.total} réservation{pagination.total !== 1 ? 's' : ''}
            </span>
          )}
        </div>

        {loading ? (
          <TableSkeleton columns={6} rows={4} />
        ) : !data?.data.length ? (
          <div className="card" style={{
            textAlign: 'center',
            color: 'var(--text-muted)',
            padding: '3rem'
          }}>
            Vous n'avez aucune réservation.{' '}
            <a href="/sessions" style={{ color: 'var(--primary)' }}>
              Parcourir les sessions →
            </a>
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
                    <th>Réservé le</th>
                    <th>Action</th>
                  </tr>
                </thead>
                <tbody>
                  {data.data.map((reservation) => (
                    <tr key={reservation.id}>
                      <td data-label="Langue">
                        <strong>
                          {reservation.session?.language ?? (
                            <em style={{ color: 'var(--text-muted)' }}>
                              Session supprimée
                            </em>
                          )}
                        </strong>
                      </td>
                      <td data-label="Date">
                        {reservation.session
                          ? new Date(
                              reservation.session.date
                            ).toLocaleDateString('fr-FR')
                          : '—'}
                      </td>
                      <td data-label="Heure">
                        {reservation.session?.time ?? '—'}
                      </td>
                      <td data-label="Lieu">
                        {reservation.session?.location ?? '—'}
                      </td>
                      <td data-label="Réservé le">
                        {new Date(
                          reservation.reservedAt
                        ).toLocaleDateString('fr-FR')}
                      </td>
                      <td data-label="Action">
                        <button
                          className="btn btn-danger btn-sm"
                          onClick={() => setConfirmTarget(reservation)}
                          disabled={cancellingId === reservation.id}
                        >
                          {cancellingId === reservation.id ? '…' : 'Annuler'}
                        </button>
                      </td>
                    </tr>
                  ))}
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

      {confirmTarget && (
        <ConfirmModal
          message={modalMessage}
          confirmLabel="Oui, annuler"
          cancelLabel="Non, garder"
          onConfirm={handleCancelConfirmed}
          onCancel={() => setConfirmTarget(null)}
        />
      )}
    </div>
  );
}

export default function ReservationsPage() {
  return (
    <Suspense fallback={<div className="spinner" style={{ marginTop: '4rem' }} />}>
      <ReservationsContent />
    </Suspense>
  );
}