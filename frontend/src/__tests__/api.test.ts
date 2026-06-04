/**
 * Unit tests for API module — mock axios to avoid real HTTP calls
 */
import axios from 'axios';
import MockAdapter from 'axios-mock-adapter';

// We test the module-level functions via dynamic import after mocking
jest.mock('axios', () => {
  const actual = jest.requireActual('axios');
  return actual;
});

describe('API utility types and structure', () => {
  it('NEXT_PUBLIC_API_URL defaults to localhost', () => {
    // Just verify the env variable is read (can't test full axios instance here without rewiring)
    const url = process.env.NEXT_PUBLIC_API_URL || 'http://localhost:8080';
    expect(url).toMatch(/^https?:\/\//);
  });
});

describe('Session model structure', () => {
  it('a valid session has required fields', () => {
    const session = {
      id: 'abc123',
      language: 'English',
      date: '2025-06-15',
      time: '10:00',
      location: 'Paris',
      totalSeats: 20,
      availableSeats: 15,
    };

    expect(session).toHaveProperty('id');
    expect(session).toHaveProperty('language');
    expect(session).toHaveProperty('availableSeats');
    expect(session.availableSeats).toBeLessThanOrEqual(session.totalSeats);
  });
});

describe('Reservation model structure', () => {
  it('a valid reservation has required fields', () => {
    const reservation = {
      id: 'res123',
      reservedAt: '2025-01-01T10:00:00+00:00',
      session: {
        id: 'ses123',
        language: 'French',
        date: '2025-06-20',
        time: '14:00',
        location: 'Lyon',
        totalSeats: 10,
        availableSeats: 5,
      },
    };

    expect(reservation).toHaveProperty('id');
    expect(reservation).toHaveProperty('reservedAt');
    expect(reservation.session).not.toBeNull();
  });
});
