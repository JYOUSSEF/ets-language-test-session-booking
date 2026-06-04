'use client';

import { useEffect, useState } from 'react';
import { useRouter } from 'next/navigation';
import { isAuthenticated, removeToken } from '@/lib/auth';

export function useAuth(requireAuth = true) {
  const router = useRouter();
  const [ready, setReady] = useState(false);

  useEffect(() => {
    if (requireAuth && !isAuthenticated()) {
      router.replace('/login');
    } else if (!requireAuth && isAuthenticated()) {
      router.replace('/sessions');
    } else {
      setReady(true);
    }
  }, [requireAuth, router]);

  const logout = () => {
    removeToken();
    router.replace('/login');
  };

  return { ready, logout };
}
