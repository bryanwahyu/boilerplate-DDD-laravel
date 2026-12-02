import { ApiError } from './errors.js';
import type { AuthToken, LoginRequest, User, ValidationErrors } from './types.js';

export interface ClientOptions {
  /** API root including the version, e.g. "https://api.example.com/api/v1". */
  baseUrl: string;
  /** Initial access token, e.g. restored from secure storage. */
  token?: string | null;
  /** Abort requests that take longer than this. Default 15 000 ms. */
  timeoutMs?: number;
  /** Custom fetch (tests, React Native, Node < 18 polyfills). */
  fetch?: typeof fetch;
  /** Allow plain http for hosts other than localhost. Never enable in production. */
  allowInsecureHttp?: boolean;
}

interface Envelope<T> {
  success: boolean;
  message: string;
  code: number;
  data: T;
}

type Method = 'GET' | 'POST' | 'PUT' | 'PATCH' | 'DELETE';

const LOCAL_HOSTS = new Set(['localhost', '127.0.0.1', '[::1]']);

export class ApiClient {
  readonly auth = {
    /** Logs in and keeps the returned token for later calls. */
    login: async (credentials: LoginRequest): Promise<AuthToken> => {
      const token = await this.request<AuthToken>('POST', '/auth/login', credentials);
      this.token = token.access_token;
      return token;
    },

    /** Revokes the current token on the server and forgets it locally. */
    logout: async (): Promise<void> => {
      try {
        await this.request<null>('POST', '/auth/logout');
      } finally {
        this.token = null;
      }
    },
  };

  readonly user = {
    me: (): Promise<User> => this.request<User>('GET', '/me'),
  };

  private token: string | null;
  private readonly baseUrl: string;
  private readonly timeoutMs: number;
  private readonly fetchFn: typeof fetch;

  constructor(options: ClientOptions) {
    const url = new URL(options.baseUrl);

    if (url.protocol !== 'https:' && !LOCAL_HOSTS.has(url.hostname) && !options.allowInsecureHttp) {
      throw new Error('ApiClient: baseUrl must use https (tokens would be sent in clear text).');
    }

    this.baseUrl = url.toString().replace(/\/+$/, '');
    this.token = options.token ?? null;
    this.timeoutMs = options.timeoutMs ?? 15_000;
    this.fetchFn = options.fetch ?? globalThis.fetch.bind(globalThis);
  }

  setToken(token: string | null): void {
    this.token = token;
  }

  getToken(): string | null {
    return this.token;
  }

  private async request<T>(method: Method, path: string, body?: unknown): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json' };

    if (body !== undefined) {
      headers['Content-Type'] = 'application/json';
    }

    if (this.token) {
      headers['Authorization'] = `Bearer ${this.token}`;
    }

    let response: Response;

    try {
      response = await this.fetchFn(this.baseUrl + path, {
        method,
        headers,
        body: body === undefined ? null : JSON.stringify(body),
        signal: AbortSignal.timeout(this.timeoutMs),
        credentials: 'omit',
      });
    } catch (cause) {
      const timedOut = cause instanceof DOMException && cause.name === 'TimeoutError';
      throw new ApiError(timedOut ? 'Request timed out.' : 'Network error.', 0);
    }

    const envelope = (await response.json().catch(() => null)) as Envelope<unknown> | null;

    if (!response.ok || envelope === null || !envelope.success) {
      throw new ApiError(
        envelope?.message ?? `HTTP ${response.status}`,
        response.status,
        response.status === 422 ? (envelope?.data as ValidationErrors) : {},
        retryAfterSeconds(response.headers.get('Retry-After')),
      );
    }

    return envelope.data as T;
  }
}

function retryAfterSeconds(header: string | null): number | null {
  if (header === null) return null;
  const seconds = Number(header);
  return Number.isFinite(seconds) ? seconds : null;
}
