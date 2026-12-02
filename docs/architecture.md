# Architecture

The code is split into two layers with one rule between them: **Domain never depends on Infra.**

```
src/Domain/   What the business does. Plain PHP: no Laravel, no Eloquent, no HTTP.
src/Infra/    How it is done here. Laravel, Eloquent, Passport, HTTP controllers.
```

`tests/Unit/Architecture/LayerTest.php` enforces the rule. It fails if a file in `src/Domain` mentions `Illuminate\`, `Laravel\`, `Symfony\`, `Infra\`, `App\` or `Database\`, or calls a helper such as `config()`, `now()` or `app()`.

## A request, end to end

`POST /api/v1/auth/login`:

```mermaid
sequenceDiagram
    participant C as Client
    participant R as LoginRequest (Infra)
    participant Ctl as AuthController (Infra)
    participant A as LoginAction (Domain)
    participant V as CredentialVerifier (contract)
    participant T as TokenIssuer (contract)
    C->>R: JSON body
    R->>R: validate rules()
    R->>Ctl: toData() returns LoginData
    Ctl->>A: execute(LoginData)
    A->>V: verify(email, password)
    V-->>A: UserData or null
    A->>T: issue(UserData, deviceName)
    T-->>A: AuthTokenData
    A-->>Ctl: AuthTokenData
    Ctl-->>C: 201 { success, message, code, data }
```

`HashCredentialVerifier` and `PassportTokenIssuer` implement the two contracts. `AuthServiceProvider` binds them. `LoginAction` does not know Passport exists.

If anything throws, `ApiExceptionRenderer` turns it into the same envelope with the right status (see [api.md](api.md#errors)).

## Building blocks

### DTOs (`Domain/<Context>/Data`)

Every value that crosses a layer boundary is a DTO. A DTO is a `final readonly` class extending `Domain\Shared\Data\Data`, with promoted constructor properties:

```php
final readonly class UserData extends Data
{
    public function __construct(
        public int $id,
        public string $name,
        public Email $email,
        public ?DateTimeImmutable $emailVerifiedAt,
        public DateTimeImmutable $createdAt,
    ) {}
}
```

`toArray()` (and `json_encode`) gives snake_case keys, ISO 8601 dates, enum values, and serialises nested DTOs and value objects. Controllers return DTOs directly; there is no separate resource class.

Input DTOs (`LoginData`) and output DTOs (`UserData`, `AuthTokenData`) use the same base class. A DTO that holds a secret keeps it out of `toArray()` and `__debugInfo()`, as `LoginData` does with the password.

### Value objects (`Domain/Shared/ValueObjects`)

Small immutable types that validate themselves. `Email` lowercases and checks its input in the constructor, so an `Email` instance is always valid. Add one when the same rule about a primitive appears in more than one place.

### Actions (`Domain/<Context>/Actions`)

One class per use case with a single `execute()` method. An action receives DTOs and primitives, depends only on Domain contracts, and returns a DTO. It is where business rules live:

```php
public function execute(PlaceOrderData $data): OrderData
{
    if ($this->orders->referenceExists($data->userId, $data->reference)) {
        throw DuplicateOrderReferenceException::make();
    }

    return $this->orders->create($data);
}
```

### Contracts (`Domain/<Context>/Contracts`)

Interfaces for anything the domain needs from outside: storage, hashing, tokens, payment gateways, mail. Keep them small and named after what the domain needs (`CredentialVerifier`), not after the technology (`PassportService`).

### Domain exceptions (`Domain/<Context>/Exceptions`)

Extend `Domain\Shared\Exceptions\DomainException`. The message is shown to API clients, so it must be safe to show. The exception says what kind of failure it is through `type()`, and never chooses an HTTP status:

| `ErrorType` | HTTP status |
|-------------|-------------|
| `Invalid` (default) | 422 |
| `NotFound` | 404 |
| `Unauthenticated` | 401 |
| `Forbidden` | 403 |
| `Conflict` | 409 |

### Infra adapters (`Infra/<Context>`)

| Folder | Holds |
|--------|-------|
| `Models/` | Eloquent models. Extend `Infra\Shared\Models\BaseModel` (or `AuthModel` for users). |
| `Repositories/` | Implement Domain repository contracts. Map models to DTOs in one static `toData()`. |
| `Services/` | Other adapters: Passport, hashing, HTTP APIs. |
| `Http/Requests/` | Validation `rules()` plus `toData()` that builds the input DTO. |
| `Http/Controllers/` | Request to DTO, call one action, return the envelope. No logic. |
| `Providers/` | Bind contracts to implementations. Listed in `bootstrap/providers.php`. |

Eloquent models never leave Infra. A repository returns a DTO, not a model.

## Rules

1. Domain code uses only PHP, its own contracts, DTOs, value objects and exceptions.
2. Data crosses a layer boundary as a DTO, never as an Eloquent model or a raw request array.
3. A controller method calls `$request->toData()`, runs one action, and returns `resolveForSuccessResponseWith(...)`.
4. Each bounded context registers its bindings in its own service provider.
5. A domain exception returns an `ErrorType`. Only `ApiExceptionRenderer` maps types to HTTP.
6. Values that come from the environment (current time, config, the authenticated user) are passed into the action, not fetched inside it.

## Principles

| Principle | Where it shows |
|-----------|----------------|
| Single responsibility | One action per use case, one adapter per contract, controllers only translate HTTP |
| Open/closed | A new exception picks its `ErrorType`; the renderer does not change |
| Liskov | Any `CredentialVerifier` works in `LoginAction`; tests use fakes |
| Interface segregation | `CredentialVerifier` and `TokenIssuer` are separate contracts |
| Dependency inversion | Actions depend on Domain contracts; providers bind Infra classes |
| DRY | One envelope builder (`InteractsWithResponse`), one model-to-DTO mapper per model |
| KISS / YAGNI | No generic base repository, base action or entity class until real code needs one |

## When to add more

The boilerplate stops at DTOs, actions and repositories on purpose. Add these when a context needs them, not before:

- **Entities or aggregates** (`Domain/<Context>/Entities`): when an object has state changes and invariants to protect (an order that moves from draft to paid and must not be paid twice).
- **Domain events**: when one context must react to another without calling it directly.
- **Queries / read models**: when list endpoints need filtering and pagination that a simple repository method cannot express cleanly. `InteractsWithResponse` already has paginated envelope helpers.
- **Transactions**: wrap multi-step writes in a `TransactionManager` contract implemented with `DB::transaction` in Infra, so the action stays framework-free.

Next: [tutorial.md](tutorial.md).
