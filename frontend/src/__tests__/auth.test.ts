import { getToken, setToken, removeToken, isAuthenticated } from '@/lib/auth';

// Mock localStorage
const localStorageMock = (() => {
  let store: Record<string, string> = {};
  return {
    getItem: (key: string) => store[key] ?? null,
    setItem: (key: string, value: string) => { store[key] = value; },
    removeItem: (key: string) => { delete store[key]; },
    clear: () => { store = {}; },
  };
})();
Object.defineProperty(window, 'localStorage', { value: localStorageMock });

describe('auth utilities', () => {
  beforeEach(() => localStorageMock.clear());

  it('returns null when no token', () => {
    expect(getToken()).toBeNull();
  });

  it('sets and gets a token', () => {
    setToken('my.jwt.token');
    expect(getToken()).toBe('my.jwt.token');
  });

  it('removes a token', () => {
    setToken('my.jwt.token');
    removeToken();
    expect(getToken()).toBeNull();
  });

  it('isAuthenticated returns false when no token', () => {
    expect(isAuthenticated()).toBe(false);
  });

  it('isAuthenticated returns true when token present', () => {
    setToken('my.jwt.token');
    expect(isAuthenticated()).toBe(true);
  });
});
