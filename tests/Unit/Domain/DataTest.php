<?php

namespace Tests\Unit\Domain;

use DateTimeImmutable;
use Domain\Auth\Data\LoginData;
use Domain\Shared\ValueObjects\Email;
use Domain\User\Data\UserData;
use PHPUnit\Framework\TestCase;

final class DataTest extends TestCase
{
    public function test_to_array_uses_snake_case_and_serialises_values(): void
    {
        $user = new UserData(
            id: 1,
            name: 'Jane',
            email: new Email('jane@example.com'),
            emailVerifiedAt: null,
            createdAt: new DateTimeImmutable('2026-01-02T03:04:05+00:00'),
        );

        $this->assertSame([
            'id' => 1,
            'name' => 'Jane',
            'email' => 'jane@example.com',
            'email_verified_at' => null,
            'created_at' => '2026-01-02T03:04:05+00:00',
        ], $user->toArray());

        $this->assertSame(json_encode($user->toArray()), json_encode($user));
    }

    public function test_login_data_never_exposes_the_password(): void
    {
        $data = new LoginData(new Email('jane@example.com'), 'super-secret', 'phone');

        $this->assertArrayNotHasKey('password', $data->toArray());
        $this->assertStringNotContainsString('super-secret', (string) json_encode($data));
        $this->assertStringNotContainsString('super-secret', print_r($data, true));
    }
}
