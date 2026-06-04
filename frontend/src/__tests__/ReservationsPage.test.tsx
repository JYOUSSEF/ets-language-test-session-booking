import { render, screen, fireEvent, waitFor } from '@testing-library/react';
import '@testing-library/jest-dom';

jest.mock('next/navigation', () => ({
  useRouter:       () => ({ replace: jest.fn() }),
  useSearchParams: () => ({ get: () => null }),
  usePathname:     () => '/reservations',
}));

jest.mock('@/lib/auth', () => ({
  isAuthenticated: () => true,
  getToken:        () => 'token',
  removeToken:     jest.fn(),
}));

jest.mock('@/hooks/useAuth', () => ({
  useAuth: () => ({ ready: true }),
}));

// Stable mock — jest.fn() captured once in the factory closure
jest.mock('@/context/UserContext', () => {
  const clearFn = jest.fn();
  const refreshFn = jest.fn();
  return {
    useUser: () => ({ user: { name: 'Test' }, clear: clearFn, refresh: refreshFn }),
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
  getReservations:   jest.fn(),
  cancelReservation: jest.fn(),
}));

import ReservationsPage from '@/app/reservations/page';
import { getReservations, cancelReservation } from '@/lib/api';

const mockReservation = {
  id: 'res1',
  reservedAt: '2025-01-10T10:00:00Z',
  session: {
    id: 's1', language: 'Français', date: '2025-06-20',
    time: '14:00', location: 'Lyon', totalSeats: 20, availableSeats: 5,
  },
};

const paginatedOne = {
  data: {
    data: [mockReservation],
    pagination: { page: 1, limit: 10, total: 1, totalPages: 1 },
  },
};

const paginatedEmpty = {
  data: {
    data: [],
    pagination: { page: 1, limit: 10, total: 0, totalPages: 1 },
  },
};

beforeEach(() => {
  jest.clearAllMocks();
  (getReservations as jest.Mock).mockResolvedValue(paginatedOne);
  (cancelReservation as jest.Mock).mockResolvedValue({});
});

describe('ReservationsPage', () => {
  it('renders reservations', async () => {
    render(<ReservationsPage />);
    await waitFor(() => expect(screen.getByText('Français')).toBeInTheDocument());
    expect(screen.getByText('Lyon')).toBeInTheDocument();
  });

  it('shows confirm modal on cancel click', async () => {
    render(<ReservationsPage />);
    await waitFor(() => screen.getByText('Français'));
    fireEvent.click(screen.getByRole('button', { name: /annuler/i }));
    await waitFor(() =>
      expect(screen.getByText(/annuler la réservation/i)).toBeInTheDocument()
    );
  });

  it('removes reservation after confirmed cancel', async () => {
    render(<ReservationsPage />);
    await waitFor(() => screen.getByText('Français'));
    fireEvent.click(screen.getByRole('button', { name: /annuler/i }));
    await waitFor(() => screen.getByText(/oui, annuler/i));
    fireEvent.click(screen.getByText(/oui, annuler/i));
    await waitFor(() =>
      expect(screen.queryByText('Français')).not.toBeInTheDocument()
    );
  });

  it('shows empty state when no reservations', async () => {
    (getReservations as jest.Mock).mockResolvedValue(paginatedEmpty);
    render(<ReservationsPage />);
    await waitFor(() =>
      expect(screen.getByText(/aucune réservation/i)).toBeInTheDocument()
    );
  });
});
