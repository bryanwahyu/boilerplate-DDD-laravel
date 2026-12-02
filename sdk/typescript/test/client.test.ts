import { describe, expect, it, vi } from 'vitest';
import { ApiClient, ApiError } from '../src/index.js';

function jsonResponse(status: number, body: unknown, headers: Record<string, string> = {}): Response {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json', ...headers },
  });
}

function clientWith(...responses: Response[]) {
  const fetch = vi.fn<typeof globalThis.fetch>();
  for (const response of responses) fetch.mockResolvedValueOnce(response);
  return { fetch, client: new ApiClient({ baseUrl: 'https://api.example.com/api/v1/', fetch }) };
}

const token = { access_token: 'abc', expires_at: '2026-12-31T00:00:00+00:00', token_type: 'Bearer' as const };
const user = { id: 1, name: 'Jane', email: 'jane@example.com', email_verified_at: null, created_at: '2026-01-01T00:00:00+00:00' };

describe('ApiClient', () => {
  it('logs in, stores the token and sends it on later calls', async () => {
    const { fetch, client } = clientWith(
      jsonResponse(201, { success: true, message: 'Logged in.', code: 201, data: token }),
      jsonResponse(200, { success: true, message: 'Profile retrieved.', code: 200, data: user }),
    );

    await client.auth.login({ email: 'jane@example.com', password: 'secret', device_name: 'web' });
    const me = await client.user.me();

    expect(me).toEqual(user);
    expect(fetch.mock.calls[0]?.[0]).toBe('https://api.example.com/api/v1/auth/login');
    expect(new Headers(fetch.mock.calls[1]?.[1]?.headers).get('Authorization')).toBe('Bearer abc');
  });

  it('throws ApiError with validation messages on 422', async () => {
    const { client } = clientWith(
      jsonResponse(422, { success: false, message: 'The given data was invalid.', code: 422, data: { email: ['Required.'] } }),
    );

    const error = await client.auth.login({ email: '', password: '', device_name: '' }).catch((e: unknown) => e);

    expect(error).toBeInstanceOf(ApiError);
    expect((error as ApiError).isValidation).toBe(true);
    expect((error as ApiError).errors).toEqual({ email: ['Required.'] });
  });

  it('exposes Retry-After on 429', async () => {
    const { client } = clientWith(
      jsonResponse(429, { success: false, message: 'Too Many Attempts.', code: 429, data: [] }, { 'Retry-After': '42' }),
    );

    const error = (await client.user.me().catch((e: unknown) => e)) as ApiError;

    expect(error.isRateLimited).toBe(true);
    expect(error.retryAfter).toBe(42);
  });

  it('forgets the token on logout even if the request fails', async () => {
    const { client } = clientWith(jsonResponse(401, { success: false, message: 'Unauthenticated.', code: 401, data: [] }));
    client.setToken('abc');

    await expect(client.auth.logout()).rejects.toBeInstanceOf(ApiError);
    expect(client.getToken()).toBeNull();
  });

  it('refuses plain http outside localhost', () => {
    expect(() => new ApiClient({ baseUrl: 'http://api.example.com' })).toThrow(/https/);
    expect(() => new ApiClient({ baseUrl: 'http://localhost:8000/api/v1' })).not.toThrow();
  });
});
