# Tutorial: build a feature

This walks through adding an **Order** context: a logged-in user places orders and reads their own orders. You end with two endpoints, a business rule, an ownership check, contract tests and a pure unit test.

Every snippet below was run through Pint, PHPStan level 9 and the test suite before it was written here.

| Endpoint | Does |
|----------|------|
| `POST /api/v1/orders` | Place an order. 409 if the user already used the reference. |
| `GET /api/v1/orders/{id}` | Read one of your own orders. 404 for anyone else's. |

## 1. Generate the context

```bash
php artisan make:domain Order
```

This creates the Domain files (DTO, repository contract, `GetOrderAction`, not-found exception), the Infra files (model, Eloquent repository, controller, service provider), a migration, and registers `OrderServiceProvider` in `bootstrap/providers.php`.

The generated `GetOrderAction` looks up any order by ID. That is fine for public data, but orders belong to a user, so the steps below scope every lookup to the owner. Skipping this is the most common API vulnerability (IDOR: user A reads user B's record by changing the ID).

## 2. Migration

`database/migrations/<timestamp>_create_orders_table.php`:

```php
Schema::create('orders', function (Blueprint $table) {
    $table->id();
    $table->foreignId('user_id')->constrained()->cascadeOnDelete();
    $table->string('reference', 64);
    $table->unsignedBigInteger('total_cents');
    $table->timestamps();

    $table->unique(['user_id', 'reference']);
});
```

Store money as integer cents, never as a float.

## 3. Domain: DTOs

`src/Domain/Order/Data/OrderData.php` (output):

```php
final readonly class OrderData extends Data
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $reference,
        public int $totalCents,
        public DateTimeImmutable $createdAt,
    ) {}
}
```

Create the input DTO with `php artisan make:dto Order PlaceOrder`, then fill it in:

```php
final readonly class PlaceOrderData extends Data
{
    public function __construct(
        public int $userId,
        public string $reference,
        public int $totalCents,
    ) {}
}
```

## 4. Domain: contract

`src/Domain/Order/Contracts/OrderRepository.php`. Describe what the domain needs, nothing more:

```php
interface OrderRepository
{
    public function findForUser(int $id, int $userId): ?OrderData;

    public function referenceExists(int $userId, string $reference): bool;

    public function create(PlaceOrderData $data): OrderData;
}
```

## 5. Domain: exception and actions

A business rule failure gets its own exception. `ErrorType::Conflict` becomes HTTP 409; the action never mentions HTTP.

`src/Domain/Order/Exceptions/DuplicateOrderReferenceException.php`:

```php
final class DuplicateOrderReferenceException extends DomainException
{
    public static function make(): self
    {
        return new self('You already have an order with this reference.');
    }

    public function type(): ErrorType
    {
        return ErrorType::Conflict;
    }
}
```

`php artisan make:action Order PlaceOrder`, then:

```php
final readonly class PlaceOrderAction
{
    public function __construct(private OrderRepository $orders) {}

    /**
     * @throws DuplicateOrderReferenceException
     */
    public function execute(PlaceOrderData $data): OrderData
    {
        if ($this->orders->referenceExists($data->userId, $data->reference)) {
            throw DuplicateOrderReferenceException::make();
        }

        return $this->orders->create($data);
    }
}
```

Change the generated `GetOrderAction` to take the owner:

```php
public function execute(int $id, int $userId): OrderData
{
    return $this->orders->findForUser($id, $userId) ?? throw OrderNotFoundException::make();
}
```

Another user's order gives 404, not 403, so nobody can probe which IDs exist.

## 6. Infra: model

`src/Infra/Order/Models/Order.php`. Only `reference` is fillable. The owner and the amount are set explicitly in the repository, so a client that sends `user_id` in the body cannot change who owns the order.

```php
/**
 * @property int $id
 * @property int $user_id
 * @property string $reference
 * @property int $total_cents
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Order extends BaseModel
{
    protected $table = 'orders';

    /** @var list<string> */
    protected $fillable = ['reference'];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'total_cents' => 'integer',
        ];
    }
}
```

## 7. Infra: repository

`src/Infra/Order/Repositories/EloquentOrderRepository.php`:

```php
final class EloquentOrderRepository implements OrderRepository
{
    public function findForUser(int $id, int $userId): ?OrderData
    {
        $order = Order::query()->whereKey($id)->where('user_id', $userId)->first();

        return $order instanceof Order ? self::toData($order) : null;
    }

    public function referenceExists(int $userId, string $reference): bool
    {
        return Order::query()->where('user_id', $userId)->where('reference', $reference)->exists();
    }

    public function create(PlaceOrderData $data): OrderData
    {
        $order = new Order(['reference' => $data->reference]);
        // Owner and money are set explicitly, never mass assigned.
        $order->user_id = $data->userId;
        $order->total_cents = $data->totalCents;
        $order->save();

        return self::toData($order);
    }

    public static function toData(Order $order): OrderData
    {
        return new OrderData(
            id: $order->id,
            userId: $order->user_id,
            reference: $order->reference,
            totalCents: $order->total_cents,
            createdAt: ($order->created_at ?? now())->toDateTimeImmutable(),
        );
    }
}
```

The generated `OrderServiceProvider` already binds `OrderRepository` to this class.

## 8. Infra: request and controller

`src/Infra/Order/Http/Requests/PlaceOrderRequest.php`. The user ID comes from the token, never from the body:

```php
final class PlaceOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'reference' => ['required', 'string', 'max:64'],
            'total_cents' => ['required', 'integer', 'min:1', 'max:100000000'],
        ];
    }

    public function toData(int $userId): PlaceOrderData
    {
        return new PlaceOrderData(
            userId: $userId,
            reference: $this->string('reference')->toString(),
            totalCents: $this->integer('total_cents'),
        );
    }
}
```

`src/Infra/Order/Http/Controllers/OrderController.php`:

```php
final class OrderController extends BaseController
{
    public function store(PlaceOrderRequest $request, PlaceOrderAction $action): JsonResponse
    {
        $userId = $this->authenticatedUser($request)->id;

        return $this->resolveForSuccessResponseWith(
            'Order placed.', $action->execute($request->toData($userId)), HttpStatus::Created,
        );
    }

    public function show(Request $request, int $id, GetOrderAction $action): JsonResponse
    {
        $userId = $this->authenticatedUser($request)->id;

        return $this->resolveForSuccessResponseWith('Order retrieved.', $action->execute($id, $userId));
    }
}
```

## 9. Routes

`routes/api/v1.php`, inside the existing `auth:api` group:

```php
Route::middleware('auth:api')->group(function (): void {
    Route::get('me', [ProfileController::class, 'show'])->name('me');

    Route::post('orders', [OrderController::class, 'store'])->name('orders.store');
    Route::get('orders/{id}', [OrderController::class, 'show'])->whereNumber('id')->name('orders.show');
});
```

Run `php artisan migrate`.

## 10. Document the contract

`tests/Feature/Http/OpenApiTest.php` fails until every route is in `docs/openapi.yaml`. Add the paths:

```yaml
  /orders:
    post:
      tags: [Order]
      operationId: placeOrder
      summary: Place an order for the authenticated user
      security:
        - bearerAuth: []
      requestBody:
        required: true
        content:
          application/json:
            schema:
              $ref: '#/components/schemas/PlaceOrderRequest'
      responses:
        '201':
          description: Order placed
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/OrderResponse'
        '401':
          $ref: '#/components/responses/Unauthenticated'
        '409':
          description: The user already has an order with this reference
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/ErrorResponse'
        '422':
          $ref: '#/components/responses/ValidationFailed'

  /orders/{id}:
    get:
      tags: [Order]
      operationId: getOrder
      summary: One of the authenticated user's orders
      security:
        - bearerAuth: []
      parameters:
        - name: id
          in: path
          required: true
          schema:
            type: integer
      responses:
        '200':
          description: Order
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/OrderResponse'
        '401':
          $ref: '#/components/responses/Unauthenticated'
        '404':
          description: No such order for this user
          content:
            application/json:
              schema:
                $ref: '#/components/schemas/ErrorResponse'
```

And the schemas under `components.schemas`:

```yaml
    PlaceOrderRequest:
      type: object
      additionalProperties: false
      required: [reference, total_cents]
      properties:
        reference:
          type: string
          maxLength: 64
        total_cents:
          type: integer
          minimum: 1
          maximum: 100000000

    Order:
      type: object
      additionalProperties: false
      required: [id, user_id, reference, total_cents, created_at]
      properties:
        id:
          type: integer
        user_id:
          type: integer
        reference:
          type: string
        total_cents:
          type: integer
        created_at:
          type: string
          format: date-time

    OrderResponse:
      type: object
      additionalProperties: false
      required: [success, message, code, data]
      properties:
        success:
          type: boolean
          enum: [true]
        message:
          type: string
        code:
          type: integer
        data:
          $ref: '#/components/schemas/Order'
```

`additionalProperties: false` matters: if the API starts returning a field the spec does not list (a password hash, an internal flag), the contract tests fail.

## 11. Tests

A pure unit test for the rule, with an in-memory repository and no database. `tests/Unit/Domain/PlaceOrderActionTest.php`:

```php
final class PlaceOrderActionTest extends TestCase
{
    public function test_it_rejects_a_reference_the_user_already_used(): void
    {
        $orders = new InMemoryOrderRepository;
        $action = new PlaceOrderAction($orders);
        $action->execute(new PlaceOrderData(userId: 1, reference: 'A-1', totalCents: 100));

        $this->expectException(DuplicateOrderReferenceException::class);

        $action->execute(new PlaceOrderData(userId: 1, reference: 'A-1', totalCents: 100));
    }
}

final class InMemoryOrderRepository implements OrderRepository
{
    /** @var list<OrderData> */
    private array $orders = [];

    public function findForUser(int $id, int $userId): ?OrderData
    {
        foreach ($this->orders as $order) {
            if ($order->id === $id && $order->userId === $userId) {
                return $order;
            }
        }

        return null;
    }

    public function referenceExists(int $userId, string $reference): bool
    {
        foreach ($this->orders as $order) {
            if ($order->userId === $userId && $order->reference === $reference) {
                return true;
            }
        }

        return false;
    }

    public function create(PlaceOrderData $data): OrderData
    {
        $order = new OrderData(count($this->orders) + 1, $data->userId, $data->reference, $data->totalCents, new DateTimeImmutable);
        $this->orders[] = $order;

        return $order;
    }
}
```

Feature tests through HTTP, checked against the spec. `tests/Feature/Order/OrderTest.php`:

```php
final class OrderTest extends TestCase
{
    use RefreshDatabase, ValidatesOpenApi;

    public function test_user_places_and_reads_an_order(): void
    {
        Passport::actingAs(User::factory()->create());

        $placed = $this->postJson('/api/v1/orders', ['reference' => 'A-1', 'total_cents' => 1999])
            ->assertCreated()
            ->assertJsonPath('data.total_cents', 1999);
        $this->assertMatchesOpenApi($placed, '/orders', 'post');

        $id = $placed->json('data.id');
        $this->assertIsInt($id);
        $shown = $this->getJson("/api/v1/orders/{$id}")->assertOk()->assertJsonPath('data.reference', 'A-1');
        $this->assertMatchesOpenApi($shown, '/orders/{id}', 'get');
    }

    public function test_duplicate_reference_is_a_conflict(): void
    {
        Passport::actingAs(User::factory()->create());
        $this->postJson('/api/v1/orders', ['reference' => 'A-1', 'total_cents' => 100])->assertCreated();

        $this->postJson('/api/v1/orders', ['reference' => 'A-1', 'total_cents' => 100])->assertConflict();
    }

    public function test_users_cannot_read_each_others_orders(): void
    {
        Passport::actingAs(User::factory()->create());
        $id = $this->postJson('/api/v1/orders', ['reference' => 'A-1', 'total_cents' => 100])->json('data.id');
        $this->assertIsInt($id);

        Passport::actingAs(User::factory()->create());

        $this->getJson("/api/v1/orders/{$id}")->assertNotFound();
    }

    public function test_owner_and_total_cannot_be_mass_assigned(): void
    {
        $owner = User::factory()->create();
        Passport::actingAs(User::factory()->create());

        $this->postJson('/api/v1/orders', [
            'reference' => 'A-1', 'total_cents' => 100, 'user_id' => $owner->id,
        ])->assertCreated();

        $this->assertDatabaseMissing('orders', ['user_id' => $owner->id]);
    }
}
```

`assertIsInt` is there for PHPStan level 9: `json()` returns `mixed`, and the assertion narrows it.

## 12. Update the SDK and check

```bash
cd sdk/typescript && npm run generate && cd -   # regenerate types from the spec
composer check                                   # style, PHPStan, tests, audit
```

Then add `api.order.place()` and `api.order.get()` to `sdk/typescript/src/client.ts`, following `user.me()`.

## Checklist for any new endpoint

- [ ] Input validated in a FormRequest, with `max` on every string and range on every number
- [ ] Owner and privileged fields come from the token or the server, never the body
- [ ] Lookups scoped to the owner where records belong to a user
- [ ] Business rules in the action, with a domain exception and the right `ErrorType`
- [ ] Route documented in `docs/openapi.yaml` with `additionalProperties: false`
- [ ] Feature test with `assertMatchesOpenApi`, plus a test that another user is refused
- [ ] `composer check` passes
