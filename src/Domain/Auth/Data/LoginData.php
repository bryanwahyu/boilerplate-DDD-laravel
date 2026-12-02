<?php

namespace Domain\Auth\Data;

use Domain\Shared\Data\Data;
use Domain\Shared\ValueObjects\Email;
use SensitiveParameter;

final readonly class LoginData extends Data
{
    public function __construct(
        public Email $email,
        #[SensitiveParameter] public string $password,
        public string $deviceName,
    ) {}

    /**
     * The password is never serialised (logs, queues, debug output).
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'email' => (string) $this->email,
            'device_name' => $this->deviceName,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return $this->toArray();
    }
}
