'use client';

import {
  createContext,
  useContext,
  useEffect,
  useState,
  useCallback,
  ReactNode
} from 'react';
import { getMe, User } from '@/lib/api';
import { isAuthenticated } from '@/lib/auth';

interface UserContextValue {
  user: User | null;
  loading: boolean;
  refresh: () => Promise<void>;
  clear: () => void;
}

const UserContext = createContext<UserContextValue>({
  user: null,
  loading: false,
  refresh: async () => {},
  clear: () => {},
});

export function UserProvider({ children }: { children: ReactNode }) {
  const [user, setUser] = useState<User | null>(null);
  // Start as true if a token exists so consumers can show a spinner immediately
  const [loading, setLoading] = useState(isAuthenticated);

  const refresh = useCallback(async () => {
    if (!isAuthenticated()) return;
    setLoading(true);
    try {
      const res = await getMe();
      setUser(res.data);
    } catch {
      setUser(null);
    } finally {
      setLoading(false);
    }
  }, []);

  const clear = useCallback(() => setUser(null), []);

  // Load user once on mount if a token exists
  useEffect(() => {
    refresh();
  }, [refresh]);

  return (
    <UserContext.Provider value={{ user, loading, refresh, clear }}>
      {children}
    </UserContext.Provider>
  );
}

export const useUser = () => useContext(UserContext);
