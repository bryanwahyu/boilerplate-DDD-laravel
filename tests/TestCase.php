<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\ClientRepository;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

abstract class TestCase extends BaseTestCase
{
    /** @var array{private: string, public: string}|null */
    private static ?array $passportKeys = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Throwaway RSA key pair per test run: tests never depend on keys on disk.
        self::$passportKeys ??= self::generateKeys();
        config([
            'passport.private_key' => self::$passportKeys['private'],
            'passport.public_key' => self::$passportKeys['public'],
        ]);
    }

    /**
     * Read a string from a JSON response, failing the test if it is missing.
     *
     * @param  TestResponse<Response>  $response
     */
    protected function jsonString(TestResponse $response, string $key): string
    {
        $value = $response->json($key);

        if (! is_string($value)) {
            $this->fail("Expected a string at [{$key}].");
        }

        return $value;
    }

    protected function createPersonalAccessClient(): void
    {
        $this->app->make(ClientRepository::class)
            ->createPersonalAccessGrantClient('Test Personal Access Client', 'users');
    }

    /**
     * @return array{private: string, public: string}
     */
    private static function generateKeys(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);

        if ($key === false || ! openssl_pkey_export($key, $private)) {
            throw new RuntimeException('Could not generate a Passport test key pair.');
        }

        $details = openssl_pkey_get_details($key);

        if ($details === false) {
            throw new RuntimeException('Could not read the Passport test public key.');
        }

        return ['private' => $private, 'public' => $details['key']];
    }
}
