import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import '@testing-library/jest-dom';

jest.mock('next/navigation', () => ({
  useRouter:       () => ({ replace: jest.fn() }),
  useSearchParams: () => ({ get: () => null }),
  usePathname:     () => '/sessions',
}));

jest.mock('@/lib/auth', () => ({
  isAuthenticated: () => true,
  getToken:        () => 'token',
  setToken:        jest.fn(),
  removeToken:     jest.fn(),
}));

jest.mock('@/hooks/useAuth', () => ({
  useAuth: () => ({ ready: true }),
}));

jest.mock('@/context/UserContext', () => {
  const clearFn = jest.fn();
  const refreshFn = jest.fn();
  return {
    useUser: () => ({
      user: { name: 'Test', email: 't@t.com' },
      clear: clearFn,
      refresh: refreshFn
    }),
    UserProvider: ({ children }: { children: React.ReactNode }) => children,
  };
});

jest.mock('@/context/ToastContext', () => {
  const addToastFn = jest.fn();
  return {
    useToast:      () => ({ addToast: addToastFn }),
    ToastProvider: ({ children }: { children: React.ReactNode }) => children,
  };
});

jest.mock('@/lib/api', () => ({
  getSessions:       jest.fn(),
  getReservations:   jest.fn(),
  createReservation: jest.fn(),
}));

import SessionsPage from '@/app/sessions/page';
import { getSessions, getReservations, createReservation } from '@/lib/api';

const mockSession = {
  id: 'sess1', language: 'Anglais', date: '2099-12-01',
  time: '10:00', location: 'Paris', totalSeats: 20, availableSeats: 15,
};

const mockSessionsResponse = {
  data: {
    data: [mockSession],
    pagination: { page: 1, limit: 10, total: 1, totalPages: 1 },
  },
};

const mockReservationsResponse = {
  data: { data: [], pagination: { page: 1, limit: 10, total: 0, totalPages: 1 } },
};

beforeEach(() => {
  jest.clearAllMocks();
  (getSessions as jest.Mock).mockResolvedValue(mockSessionsResponse);
  (getReservations as jest.Mock).mockResolvedValue(mockReservationsResponse);
  (createReservation as jest.Mock).mockResolvedValue({
    data: { id: 'res1', session: mockSession }
  });
});

describe('SessionsPage', () => {
  it('renders sessions table after load', async () => {
    render(<SessionsPage />);
    await waitFor(() => expect(screen.getByText('Anglais')).toBeInTheDocument());
    expect(screen.getByText('Paris')).toBeInTheDocument();
  });

  it('shows skeleton while loading', () => {
    // Never resolves — keeps loading state
    (getSessions as jest.Mock).mockImplementation(() => new Promise(() => {}));
    render(<SessionsPage />);
    expect(screen.queryByText('Anglais')).not.toBeInTheDocument();
    // Skeleton skel-h divs are present
    expect(document.querySelector('.skel-h')).toBeInTheDocument();
  });

  it('removes session from table after booking', async () => {
    render(<SessionsPage />);
    await waitFor(() => screen.getByText('Anglais'));
    fireEvent.click(screen.getByRole('button', { name: /réserver/i }));
    await waitFor(() =>
      expect(screen.queryByText('Anglais')).not.toBeInTheDocument()
    );
  });

  it('hides already-booked sessions on initial load', async () => {
    const reservedSession = {
      id: 'r1',
      reservedAt: new Date().toISOString(),
      session: mockSession
    };
    (getReservations as jest.Mock).mockResolvedValue({
      data: {
        data: [reservedSession],
        pagination: { page: 1, limit: 10, total: 1, totalPages: 1 },
      },
    });
    render(<SessionsPage />);
    // Wait for load to complete (no other sessions, so show empty message)
    await waitFor(() =>
      expect(screen.queryByText('Anglais')).not.toBeInTheDocument()
    );
  });
});
