import type { ValidationErrors } from './types.js';

/**
 * Any non-2xx answer from the API, or a network / timeout failure (status 0).
 */
export class ApiError extends Error {
  override readonly name = 'ApiError';

  constructor(
    message: string,
    readonly status: number,
    readonly errors: ValidationErrors = {},
    /** Seconds to wait before retrying, when the API sent Retry-After (429). */
    readonly retryAfter: number | null = null,
  ) {
    super(message);
  }

  get isUnauthenticated(): boolean {
    return this.status === 401;
  }

  get isValidation(): boolean {
    return this.status === 422;
  }

  get isRateLimited(): boolean {
    return this.status === 429;
  }
}
