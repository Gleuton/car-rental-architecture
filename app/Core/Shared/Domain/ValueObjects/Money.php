<?php

declare(strict_types=1);

namespace App\Core\Shared\Domain\ValueObjects;

use App\Core\Shared\Domain\Errors\SharedError;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;

final readonly class Money
{
    private function __construct(public int $cents) {}

    /**
     * @throws SharedDomainException
     */
    public static function fromCents(int $cents): self
    {
        if ($cents < 0) {
            throw new SharedDomainException(SharedError::NEGATIVE_MONEY);
        }

        return new self($cents);
    }

    /**
     * @throws SharedDomainException
     */
    public function multiply(int $factor): self
    {
        return self::fromCents($this->cents * $factor);
    }

    public function equals(self $other): bool
    {
        return $this->cents === $other->cents;
    }
}
