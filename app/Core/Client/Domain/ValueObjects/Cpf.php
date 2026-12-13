<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\ValueObjects;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;

final readonly class Cpf
{
    private const int LENGTH = 11;

    private const int BASE_LENGTH = 9;

    private const int CHECK_DIGIT_MODULUS = 11;

    private function __construct(public string $value) {}

    /**
     * @throws ClientDomainException
     */
    public static function fromString(string $value): self
    {
        $digits = implode('', array_filter(str_split($value), ctype_digit(...)));

        if (! self::isValid($digits)) {
            throw new ClientDomainException(ClientError::INVALID_CPF);
        }

        return new self($digits);
    }

    public function equals(self $other): bool
    {
        return $this->value === $other->value;
    }

    private static function isValid(string $digits): bool
    {
        return strlen($digits) === self::LENGTH
            && ! self::hasAllDigitsEqual($digits)
            && self::hasMatchingCheckDigits($digits);
    }

    private static function hasAllDigitsEqual(string $digits): bool
    {
        return count(array_unique(str_split($digits))) === 1;
    }

    private static function hasMatchingCheckDigits(string $digits): bool
    {
        $base = substr($digits, 0, self::BASE_LENGTH);
        $firstCheckDigit = self::checkDigitFor($base);
        $secondCheckDigit = self::checkDigitFor($base.$firstCheckDigit);

        return substr($digits, self::BASE_LENGTH) === $firstCheckDigit.$secondCheckDigit;
    }

    private static function checkDigitFor(string $partialDigits): string
    {
        $weights = range(strlen($partialDigits) + 1, 2);
        $weightedDigits = array_map(
            static fn (string $digit, int $weight): int => (int) $digit * $weight,
            str_split($partialDigits),
            $weights,
        );
        $remainder = array_sum($weightedDigits) % self::CHECK_DIGIT_MODULUS;

        return (string) ($remainder < 2 ? 0 : self::CHECK_DIGIT_MODULUS - $remainder);
    }
}
