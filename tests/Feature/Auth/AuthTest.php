<?php

namespace Tests\Feature\Auth;

use Illuminate\Database\Eloquent\MassAssignmentException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Infra\User\Models\User;
use Symfony\Component\HttpFoundation\Response;
use Tests\Concerns\ValidatesOpenApi;
use Tests\TestCase;

final class AuthTest extends TestCase
{
    use RefreshDatabase, ValidatesOpenApi;

    private const LOGIN = '/api/v1/auth/login';

    private const LOGOUT = '/api/v1/auth/logout';

    private const ME = '/api/v1/me';

    protected function setUp(): void
    {
        parent::setUp();

        $this->createPersonalAccessClient();
    }

    public function test_user_can_log_in_and_read_profile(): void
    {
        $user = User::factory()->create(['email' => 'jane@example.com']);

        $login = $this->login('JANE@example.com')->assertCreated();

        $this->withToken($this->jsonString($login, 'data.access_token'))
            ->getJson(self::ME)
            ->assertOk()
            ->assertJsonPath('data.id', $user->id)
            ->assertJsonPath('data.email', 'jane@example.com');

        $this->assertMatchesOpenApi($this->getJson(self::ME), self::ME, 'get');
    }

    public function test_wrong_password_and_unknown_email_get_the_same_answer(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $wrongPassword = $this->login('jane@example.com', 'nope')->assertUnauthorized();
        $unknownEmail = $this->login('ghost@example.com', 'nope')->assertUnauthorized();

        $this->assertSame($wrongPassword->json(), $unknownEmail->json());
    }

    public function test_login_validates_input(): void
    {
        $response = $this->postJson(self::LOGIN, ['email' => 'not-an-email'])
            ->assertUnprocessable()
            ->assertJsonValidationErrorFor('email', 'data')
            ->assertJsonValidationErrorFor('password', 'data')
            ->assertJsonValidationErrorFor('device_name', 'data');

        $this->assertMatchesOpenApi($response, self::LOGIN, 'post');
    }

    public function test_login_is_rate_limited(): void
    {
        for ($i = 0; $i < config()->integer('security.rate_limits.auth_per_minute'); $i++) {
            $this->login('jane@example.com', 'nope')->assertUnauthorized();
        }

        $this->login('jane@example.com', 'nope')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After');
    }

    public function test_login_is_rate_limited_per_account_across_ips(): void
    {
        config(['security.rate_limits.auth_per_account_per_hour' => 3]);

        foreach (['10.0.0.1', '10.0.0.2', '10.0.0.3'] as $ip) {
            $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->login('jane@example.com', 'nope')
                ->assertUnauthorized();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.4'])
            ->login('JANE@example.com', 'nope')
            ->assertTooManyRequests();

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.4'])
            ->login('someone-else@example.com', 'nope')
            ->assertUnauthorized();
    }

    public function test_login_token_expires_after_the_personal_token_ttl(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);

        $expiresAt = $this->jsonString($this->login('jane@example.com'), 'data.expires_at');

        $this->assertEqualsWithDelta(
            now()->addDays(config()->integer('security.passport.personal_token_ttl_days'))->getTimestamp(),
            strtotime($expiresAt),
            60,
        );
    }

    public function test_logout_revokes_the_token(): void
    {
        User::factory()->create(['email' => 'jane@example.com']);
        $token = $this->jsonString($this->login('jane@example.com'), 'data.access_token');

        $logout = $this->withToken($token)->postJson(self::LOGOUT)->assertOk();
        $this->assertMatchesOpenApi($logout, self::LOGOUT, 'post');

        $this->app['auth']->forgetGuards();

        $this->withToken($token)->getJson(self::ME)->assertUnauthorized();
    }

    public function test_profile_requires_authentication(): void
    {
        $this->getJson(self::ME)
            ->assertUnauthorized()
            ->assertExactJson(['success' => false, 'message' => 'Unauthenticated.', 'code' => 401, 'data' => []]);
    }

    public function test_user_cannot_mass_assign_unlisted_attributes(): void
    {
        $this->expectException(MassAssignmentException::class);

        User::query()->create([
            'name' => 'Eve',
            'email' => 'eve@example.com',
            'password' => 'password',
            'email_verified_at' => now(),
        ]);
    }

    /**
     * Logs in and checks the response against the OpenAPI contract.
     *
     * @return TestResponse<Response>
     */
    private function login(string $email, string $password = 'password'): TestResponse
    {
        return $this->assertMatchesOpenApi(
            $this->postJson(self::LOGIN, ['email' => $email, 'password' => $password, 'device_name' => 'phone']),
            self::LOGIN,
            'post',
        );
    }
}
