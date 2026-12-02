<?php

namespace Tests\Feature\Http;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

final class SecurityTest extends TestCase
{
    public function test_api_responses_carry_security_headers(): void
    {
        $this->getJson('/api/v1/me')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'")
            ->assertHeaderMissing('X-Powered-By');
    }

    public function test_hsts_is_sent_over_https_only(): void
    {
        $this->get('https://localhost/up')->assertHeader('Strict-Transport-Security');
        $this->get('http://localhost/up')->assertHeaderMissing('Strict-Transport-Security');
    }

    public function test_api_returns_json_even_without_accept_header(): void
    {
        $this->get('/api/v1/does-not-exist')
            ->assertNotFound()
            ->assertExactJson(['success' => false, 'message' => 'Not Found.', 'code' => 404, 'data' => []]);
    }

    public function test_server_errors_hide_details_when_debug_is_off(): void
    {
        config(['app.debug' => false]);
        Route::get('/api/v1/boom', fn () => throw new \RuntimeException('secret SQL detail'));

        $response = $this->getJson('/api/v1/boom');

        $response->assertStatus(500)->assertJsonPath('message', 'Server error.');
        $this->assertStringNotContainsString('secret SQL detail', $response->content());
    }

    public function test_cors_rejects_unknown_origins_by_default(): void
    {
        config(['cors.allowed_origins' => ['https://app.example', 'https://admin.example']]);

        $allowed = $this->withHeaders(['Origin' => 'https://app.example', 'Access-Control-Request-Method' => 'GET'])
            ->options('/api/v1/me');
        $denied = $this->withHeaders(['Origin' => 'https://evil.example', 'Access-Control-Request-Method' => 'GET'])
            ->options('/api/v1/me');

        $allowed->assertHeader('Access-Control-Allow-Origin', 'https://app.example');
        $this->assertNotSame('https://evil.example', $denied->headers->get('Access-Control-Allow-Origin'));
        $this->assertNotSame('*', $denied->headers->get('Access-Control-Allow-Origin'));
    }
}
