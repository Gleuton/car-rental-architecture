<?php

declare(strict_types=1);

namespace App\Core\ApiAuth\Application\DTOs;

readonly class LoginDTO
{
    public function __construct(
        public string $email,
        public string $password
    ) {}
}
