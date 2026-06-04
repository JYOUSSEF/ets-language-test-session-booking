'use client';

import Link from 'next/link';
import { usePathname, useRouter } from 'next/navigation';
import { removeToken } from '@/lib/auth';
import { useUser } from '@/context/UserContext';

export default function Navbar() {
  const pathname = usePathname();
  const router = useRouter();
  const { user, clear } = useUser();

  const logout = () => {
    removeToken();
    clear();
    router.replace('/login');
  };

  return (
    <nav className="navbar">
      <div className="container navbar-inner">
        <Link href="/sessions" className="navbar-brand">🌐 ETS</Link>
        <div className="navbar-links">
            <Link
              href="/sessions"
              className={pathname === '/sessions' ? 'active' : ''}
            >
              Sessions
            </Link>
            <Link
              href="/reservations"
              className={pathname === '/reservations' ? 'active' : ''}
            >
              Mes réservations
            </Link>
            <Link
              href="/account"
              className={pathname === '/account' ? 'active' : ''}
            >
              Mon compte
            </Link>
            <button
              className="btn btn-outline btn-sm"
              onClick={logout}
            >
              Déconnexion
            </button>
          </div>
      </div>
    </nav>
  );
}
