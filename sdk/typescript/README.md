# @sarana/api-sdk

Typed client for the DDD Boilerplate API. No runtime dependencies. Works in browsers and Node 18+.

```bash
npm install @sarana/api-sdk
```

```ts
import { ApiClient, ApiError } from '@sarana/api-sdk';

const api = new ApiClient({ baseUrl: 'https://api.example.com/api/v1' });

try {
  await api.auth.login({ email: 'jane@example.com', password: '...', device_name: 'web' });
  const me = await api.user.me();
  await api.auth.logout();
} catch (error) {
  if (error instanceof ApiError) {
    if (error.isValidation) console.log(error.errors);      // { email: ['...'] }
    if (error.isRateLimited) console.log(error.retryAfter); // seconds
    if (error.isUnauthenticated) { /* send the user to login */ }
  }
}
```

`login()` keeps the token in memory and sends it on later calls. To restore a session, pass `token` to the constructor or call `setToken()`. Where you persist the token is your choice: prefer secure, httpOnly storage over `localStorage`.

The client refuses plain `http://` for anything but localhost, so tokens are never sent unencrypted. Requests time out after 15 seconds (`timeoutMs`) and never send cookies.

## Development

Types in `src/schema.ts` are generated from `docs/openapi.yaml` at the repo root. Do not edit that file by hand.

```bash
npm install
npm run check   # generate types, typecheck, test, build
```

Release: bump `version` in `package.json`, then push a tag `sdk-v<version>`. The `SDK release` workflow publishes to npm with provenance.
