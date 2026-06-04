/**
 * Integration test for LoginPage component
 */
import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import '@testing-library/jest-dom';
import { AxiosError } from 'axios';

// Mock Next.js navigation
jest.mock('next/navigation', () => ({
  useRouter: () => ({ replace: jest.fn() }),
  usePathname: () => '/login',
}));

// Mock auth utilities
jest.mock('@/lib/auth', () => ({
  isAuthenticated: () => false,
  setToken: jest.fn(),
  removeToken: jest.fn(),
  getToken: () => null,
}));

// Mock auth hook
jest.mock('@/hooks/useAuth', () => ({
  useAuth: () => ({ ready: true }),
}));

// Mock user context
jest.mock('@/context/UserContext', () => ({
  useUser: () => ({ user: null, loading: false, refresh: jest.fn() }),
  UserProvider: ({ children }: { children: React.ReactNode }) => children,
}));

// Mock API calls
jest.mock('@/lib/api', () => ({
  login: jest.fn(),
  register: jest.fn(),
}));

import LoginPage from '@/app/login/page';
import { login, register } from '@/lib/api';

describe('LoginPage', () => {
  beforeEach(() => {
    jest.clearAllMocks();
  });

  it('renders login form by default', () => {
    render(<LoginPage />);
    expect(screen.getByRole('heading', { name: /connexion/i })).toBeInTheDocument();
    expect(screen.getByLabelText(/email/i)).toBeInTheDocument();
    expect(screen.getByLabelText(/mot de passe/i)).toBeInTheDocument();
  });

  it('switches to register mode', () => {
    render(<LoginPage />);
    fireEvent.click(screen.getByText(/créer un compte/i));
    expect(screen.getByLabelText(/nom complet/i)).toBeInTheDocument();
  });

  it('shows error on failed login', async () => {
    const axiosError = new AxiosError(
      'Request failed',
      undefined,
      {},
      null,
      { status: 401, data: { error: 'Invalid credentials' } } as any
    );

    (login as jest.Mock).mockRejectedValueOnce(axiosError);

    render(<LoginPage />);
    fireEvent.change(screen.getByLabelText(/email/i), { target: { value: 'bad@test.com' } });
    fireEvent.change(screen.getByLabelText(/mot de passe/i), { target: { value: 'wrongpass' } });
    fireEvent.click(screen.getByRole('button', { name: /se connecter/i }));

    await waitFor(() => {
      expect(screen.getByText(/invalid credentials/i)).toBeInTheDocument();
    });
  });

  it('calls login API with correct credentials', async () => {
    (login as jest.Mock).mockResolvedValueOnce({ data: { token: 'test.jwt.token' } });

    render(<LoginPage />);
    fireEvent.change(screen.getByLabelText(/email/i), { target: { value: 'user@test.com' } });
    fireEvent.change(screen.getByLabelText(/mot de passe/i), { target: { value: 'password123' } });
    fireEvent.click(screen.getByRole('button', { name: /se connecter/i }));

    await waitFor(() => {
      expect(login).toHaveBeenCalledWith({ email: 'user@test.com', password: 'password123' });
    });
  });
});