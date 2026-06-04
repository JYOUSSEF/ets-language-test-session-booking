'use client';

import { useState, useEffect, FormEvent } from 'react';
import { useRouter } from 'next/navigation';
import { login, register } from '@/lib/api';
import { setToken } from '@/lib/auth';
import { useAuth } from '@/hooks/useAuth';
import { extractErrorMessage } from '@/lib/apiError';
import { useUser } from '@/context/UserContext';

type Mode = 'login' | 'register';

export default function LoginPage() {
  const router = useRouter();
  const { ready } = useAuth(false);
  const { refresh } = useUser();

  const [mode, setMode] = useState<Mode>('login');
  const [name, setName] = useState('');
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [error, setError] = useState('');
  const [info, setInfo] = useState('');
  const [loading, setLoading] = useState(false);

  // Pick up expiration message left by the Axios interceptor
  useEffect(() => {
    const msg = sessionStorage.getItem('auth_message');
    if (msg) {
      setInfo(msg);
      sessionStorage.removeItem('auth_message');
    }
  }, []);

  if (!ready) return null;

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setError('');
    setLoading(true);

    try {
      if (mode === 'login') {
        const res = await login({ email, password });
        setToken(res.data.token);
        await refresh();
        router.replace('/reservations');
      } else {
        await register({ name, email, password });
        const res = await login({ email, password });
        setToken(res.data.token);
        await refresh();
        router.replace('/reservations');
      }
    } catch (err: unknown) {
      setError(extractErrorMessage(err, 'Identifiants invalides ou serveur'));
    } finally {
      setLoading(false);
    }
  };

  const buttonLabel = loading
    ? 'Chargement…'
    : mode === 'login'
      ? 'Se connecter'
      : 'Créer le compte';

  return (
    <div className="auth-page">
      <div className="card auth-card">
        <h1 className="auth-title">
          {mode === 'login' ? 'Connexion' : 'Créer un compte'}
        </h1>
        <p className="auth-subtitle">
{mode === 'login'
            ? 'Accédez à votre espace de réservation'
            : 'Rejoignez ETS pour réserver des sessions'
           }
        </p>

        {info && (
          <div
            className="alert"
            style={{
              background: '#eff6ff',
              border: '1px solid #93c5fd',
              color: '#1d4ed8'
            }}
          >
            {info}
          </div>
        )}
        {error && <div className="alert alert-error">{error}</div>}

        <form onSubmit={handleSubmit}>
          {mode === 'register' && (
            <div className="form-group">
              <label className="form-label" htmlFor="name">
                Nom complet
              </label>
              <input
                id="name"
                className="form-input"
                type="text"
                value={name}
                onChange={(e) => setName(e.target.value)}
                required
                minLength={2}
                placeholder="Jean Dupont"
              />
            </div>
          )}

          <div className="form-group">
            <label className="form-label" htmlFor="email">
              Email
            </label>
            <input
              id="email"
              className="form-input"
              type="email"
              value={email}
              onChange={(e) => setEmail(e.target.value)}
              required
              placeholder="jean@example.com"
            />
          </div>

          <div className="form-group">
            <label className="form-label" htmlFor="password">
              Mot de passe
            </label>
            <input
              id="password"
              className="form-input"
              type="password"
              value={password}
              onChange={(e) => setPassword(e.target.value)}
              required
              minLength={6}
              placeholder="••••••••"
            />
          </div>

          <button
            type="submit"
            className="btn btn-primary"
            style={{ width: '100%' }}
            disabled={loading}
          >
            {buttonLabel}
          </button>
        </form>

        <p style={{
          marginTop: '1rem',
          textAlign: 'center',
          fontSize: '0.9rem',
          color: 'var(--text-muted)'
        }}>
          {mode === 'login' ? "Pas encore de compte ? " : 'Déjà un compte ? '}
          <button
            onClick={() => {
              setMode(mode === 'login' ? 'register' : 'login');
              setError('');
            }}
            style={{
              color: 'var(--primary)',
              background: 'none',
              border: 'none',
              cursor: 'pointer',
              fontWeight: 500
            }}
          >
            {mode === 'login' ? 'Créer un compte' : 'Se connecter'}
          </button>
        </p>
      </div>
    </div>
  );
}