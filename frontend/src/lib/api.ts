import axios, { AxiosError } from 'axios';

const API_URL = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8080';

const api = axios.create({
  baseURL: API_URL,
  headers: { 'Content-Type': 'application/json' },
});

// Attach JWT to every request
api.interceptors.request.use((config) => {
  if (typeof window !== 'undefined') {
    const token = localStorage.getItem('token');
    if (token) {
      config.headers.Authorization = `Bearer ${token}`;
    }
  }
  return config;
});

// Redirect to login on 401 with expiration message
api.interceptors.response.use(
  (response) => response,
  (error: AxiosError) => {
    if (error.response?.status === 401 && typeof window !== 'undefined') {
      const isLoginRoute = error.config?.url?.includes('/api/auth/login');
      if (!isLoginRoute) {
        // Session expired mid-navigation — show message on login page
        sessionStorage.setItem(
          'auth_message',
          'Votre session a expiré. Veuillez vous reconnecter.'
        );
        localStorage.removeItem('token');
        window.location.href = '/login';
      }
    }
    return Promise.reject(error);
  }
);

// ─── Auth ───

// ─── User ───

// ─── Sessions ───

// ─── Reservations ───

export interface Reservation {
  id: string;
  reservedAt: string;
  session: Session | null;
}

export interface PaginatedReservations {
  data: Reservation[];
  pagination: { page: number; limit: number; total: number; totalPages: number };
}

export const getReservations = (page = 1, limit = 10) =>
  api.get<PaginatedReservations>('/api/reservations', { params: { page, limit } });

export const createReservation = (sessionId: string) =>
  api.post<Reservation>('/api/reservations', { sessionId });

export const cancelReservation = (id: string) =>
  api.delete(`/api/reservations/${id}`);

export default api;
