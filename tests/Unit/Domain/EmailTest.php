<?php

namespace Tests\Unit\Domain;

use Domain\Shared\Exceptions\InvalidValueException;
use Domain\Shared\ValueObjects\Email;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class EmailTest extends TestCase
{
    public function test_it_normalises_the_address(): void
    {
        $email = new Email('  John.Doe@Example.COM ');

        $this->assertSame('john.doe@example.com', $email->value);
        $this->assertTrue($email->equals(new Email('john.doe@example.com')));
    }

    #[DataProvider('invalidAddresses')]
    public function test_it_rejects_invalid_addresses(string $value): void
    {
        $this->expectException(InvalidValueException::class);

        new Email($value);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function invalidAddresses(): array
    {
        return [
            'empty' => [''],
            'no at' => ['john.example.com'],
            'no domain' => ['john@'],
        ];
    }
}
