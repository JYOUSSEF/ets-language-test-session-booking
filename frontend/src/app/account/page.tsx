'use client';

import { useState, useEffect, FormEvent } from 'react';
import { useRouter } from 'next/navigation';
import Navbar from '@/components/Navbar';
import { updateMe } from '@/lib/api';
import { useAuth } from '@/hooks/useAuth';
import { useUser } from '@/context/UserContext';
import { isAxiosError } from 'axios';

export default function AccountPage() {
  const { ready } = useAuth(true);
  const { user, loading, refresh } = useUser();

  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [saving, setSaving] = useState(false);
  const [success, setSuccess] = useState('');
  const [error, setError] = useState('');

  // Sync form fields when user loads from context
  useEffect(() => {
    if (user) {
      setName(user.name);
      setEmail(user.email);
    }
  }, [user]);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError('');
    setSuccess('');
    setSaving(true);
    try {
      await updateMe({ name, email });
      await refresh();
      setSuccess('Profil mis à jour avec succès');
    } catch (err: unknown) {
      const data = isAxiosError(err) ? err.response?.data : undefined;
      if (data?.errors) {
        setError(Object.values<string>(data.errors).join(', '));
      } else if (data?.error) {
        setError(data.error);
      } else {
        setError('Erreur lors de la mise à jour');
      }
    } finally {
      setSaving(false);
    }
  };

  if (!ready) return null;

  return (
    <div className="page">
      <Navbar />
      <div className="container" style={{ paddingTop: '2rem', maxWidth: 600 }}>
        <div className="page-header">
          <h1 className="page-title">Mon compte</h1>
        </div>

        {(loading || !user) ? (
          <div className="spinner" />
        ) : (
          <div className="card">
            {error && <div className="alert alert-error">{error}</div>}
            {success && <div className="alert alert-success">{success}</div>}

            <form onSubmit={handleSubmit}>
              <div className="form-group">
                <label className="form-label">Nom complet</label>
                <input
                  className="form-input"
                  type="text"
                  value={name}
                  onChange={(e) => setName(e.target.value)}
                  required
                  minLength={2}
                />
              </div>

              <div className="form-group">
                <label className="form-label">Email</label>
                <input
                  className="form-input"
                  type="email"
                  value={email}
                  onChange={(e) => setEmail(e.target.value)}
                  required
                />
              </div>

              {user && (
                <p style={{
                  fontSize: '0.85rem',
                  color: 'var(--text-muted)',
                  marginBottom: '1rem'
                }}>
                  Membre depuis le{' '}
                  {new Date(user.createdAt).toLocaleDateString('fr-FR')}
                </p>
              )}

              <button type="submit" className="btn btn-primary" disabled={saving}>
                {saving ? 'Enregistrement…' : 'Sauvegarder les modifications'}
              </button>
            </form>
          </div>
        )}
      </div>
    </div>
  );
}