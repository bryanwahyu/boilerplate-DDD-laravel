# API conventions

Base URL: `https://<host>/api/v1`. The full contract is [`openapi.yaml`](openapi.yaml), also served at `GET /api/v1/openapi.yaml` (off by default in production, set with `API_DOCS_PUBLIC`).

## Requests

- Send `Content-Type: application/json`. API routes always answer in JSON, whatever `Accept` says.
- Authenticated routes need `Authorization: Bearer <access_token>`.
- Field names are snake_case in both directions.
- Dates are ISO 8601 with offset (`2026-12-02T13:36:46+00:00`).
- Money is integer minor units (`total_cents`), never floats.

## Response envelope

Every response, success or error, has the same shape:

```json
{
  "success": true,
  "message": "Logged in.",
  "code": 201,
  "data": {
    "access_token": "eyJ0eXAiOi...",
    "expires_at": "2026-12-02T14:36:46+00:00",
    "token_type": "Bearer"
  }
}
```

`code` repeats the HTTP status. Paginated responses add `meta`:

```json
"meta": {
  "next_page_url": "https://api.example.com/api/v1/orders?page=3",
  "prev_page_url": "https://api.example.com/api/v1/orders?page=1",
  "total": 42, "per_page": 15, "current_page": 2, "last_page": 3
}
```

Cursor pagination (`resolveForSuccessResponseWithCursorPage`) returns `next_page_url`, `prev_page_url` and `per_page` only.

In a controller:

| Helper | Use for |
|--------|---------|
| `resolveForSuccessResponseWith($message, $data, $status)` | Any success. `$data` can be a DTO, a list of DTOs or `null`. |
| `resolveForSuccessResponseWithPage($message, $paginator)` | Length-aware pagination |
| `resolveForSuccessResponseWithCursorPage($message, $paginator)` | Cursor pagination |

Errors are produced by `ApiExceptionRenderer`. Throw, do not build error responses by hand.

## Errors

| Status | When | `message` | `data` |
|--------|------|-----------|--------|
| 401 | No token, bad, expired or revoked token, wrong credentials | `Unauthenticated.` or the domain message | `[]` |
| 403 | `ErrorType::Forbidden` | Domain message | `[]` |
| 404 | Unknown route or `ErrorType::NotFound` | `Not Found.` or the domain message | `[]` |
| 405 | Wrong method | Framework message naming the method | `[]` |
| 409 | `ErrorType::Conflict` | Domain message | `[]` |
| 422 | Validation failed, or `ErrorType::Invalid` | `The given data was invalid.` or the domain message | Field errors (validation only) |
| 429 | Rate limit hit | `Too Many Attempts.` | `[]`, with `Retry-After` header |
| 500 | Anything unexpected | `Server error.` | `[]` (debug details only when `APP_DEBUG=true`) |

Validation errors:

```json
{
  "success": false,
  "message": "The given data was invalid.",
  "code": 422,
  "data": {
    "email": ["The email field must be a valid email address."],
    "password": ["The password field is required."]
  }
}
```

A 404 never names the model or ID, and a 500 never shows the exception unless debug is on.

## Authentication

Tokens are Passport personal access tokens (JWT, signed with the RSA key pair).

| Step | Request |
|------|---------|
| Log in | `POST /auth/login` with `email`, `password`, `device_name`. Returns `access_token` and `expires_at`. |
| Call | Send `Authorization: Bearer <access_token>` |
| Log out | `POST /auth/logout`. Revokes the token used for the call. |

Tokens last `PASSPORT_PERSONAL_TOKEN_TTL` days (7 by default). There is no refresh on `/auth/login` tokens: log in again after `expires_at`. `POST /oauth/token` is the standard OAuth2 endpoint for clients you create with `php artisan passport:client`.

Wrong password and unknown e-mail get the same 401 response, in about the same time.

## Rate limits

| Limiter | Applies to | Limit |
|---------|-----------|-------|
| `auth` | `POST /auth/login`, `POST /oauth/token` | `RATE_LIMIT_AUTH` per minute (5) per e-mail and IP, 4 times that per IP, and `RATE_LIMIT_AUTH_ACCOUNT` per hour (20) per e-mail from any IP |
| `api` | Every API route | `RATE_LIMIT_API` per minute (60) per user, or per IP when logged out |

Responses carry `X-RateLimit-Limit` and `X-RateLimit-Remaining`. A 429 carries `Retry-After` in seconds. All three are exposed to browsers through CORS.

## CORS

No origin is allowed until you list it in `CORS_ALLOWED_ORIGINS` (comma separated, exact origins such as `https://app.example.com`). Allowed headers: `Accept`, `Authorization`, `Content-Type`, `X-Requested-With`. Cookies are not sent unless `CORS_SUPPORTS_CREDENTIALS=true`; the API uses bearer tokens, so leave it off.

## Endpoints

| Method | Path | Auth | Notes |
|--------|------|------|-------|
| POST | `/api/v1/auth/login` | no | Throttled by `auth` |
| POST | `/api/v1/auth/logout` | Bearer | Revokes the current token |
| GET | `/api/v1/me` | Bearer | Current user |
| GET | `/api/v1/openapi.yaml` | no | The contract |
| POST | `/oauth/token` | no | Passport. Throttled by `auth` |
| GET | `/up` | no | Health check (200 when the app boots) |

## Versioning

Routes live in `routes/api/v1.php` under the `/api/v1` prefix. Adding fields or endpoints is a minor change. Removing or renaming a field, or changing its type, needs a `v2` route file and a new spec. The SDK follows semver: a breaking API change is a major SDK release.

## Clients

- TypeScript: [`@sarana/api-sdk`](../sdk/typescript/README.md), generated from the spec.
- Anything else: generate from `openapi.yaml` with openapi-generator, or import it into Postman or Insomnia.
