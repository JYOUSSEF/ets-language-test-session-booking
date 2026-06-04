import { isAxiosError } from 'axios';

export interface ApiValidationError {
  errors: Record<string, string>;
}

export interface ApiSimpleError {
  error: string;
}

/**
 * Extracts a human-readable error message from an Axios error.
 * Handles both `{ error: "..." }` and `{ errors: { field: "..." } }` shapes.
 */
export function extractErrorMessage(
  err: unknown,
  fallback = 'Une erreur inattendue est survenue'
): string {
  if (!isAxiosError(err)) return fallback;

  const data = err.response?.data;

  if (!data) return err.message || fallback;

  if (typeof data.error === 'string') return data.error;

  if (data.errors && typeof data.errors === 'object') {
    return Object.values<string>(data.errors).join(', ');
  }

  return fallback;
}

/**
 * Returns true when the error is an Axios 401 (unauthenticated).
 */
export function isUnauthorized(err: unknown): boolean {
  return isAxiosError(err) && err.response?.status === 401;
}

/**
 * Returns true when the error is an Axios 409 (conflict / duplicate).
 */
export function isConflict(err: unknown): boolean {
  return isAxiosError(err) && err.response?.status === 409;
}
