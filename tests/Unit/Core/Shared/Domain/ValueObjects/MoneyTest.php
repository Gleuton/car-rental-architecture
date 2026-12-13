<?php

declare(strict_types=1);

use App\Core\Shared\Domain\Errors\SharedError;
use App\Core\Shared\Domain\Exceptions\SharedDomainException;
use App\Core\Shared\Domain\ValueObjects\Money;

it('creates money from non negative cents', function (int $cents) {
    expect(Money::fromCents($cents)->cents)->toBe($cents);
})->with([
    'zero' => 0,
    'one cent' => 1,
    'many cents' => 123456,
]);

it('rejects negative cents', function () {
    Money::fromCents(-1);
})->throws(SharedDomainException::class, SharedError::NEGATIVE_MONEY->message());

it('exposes error metadata on negative money', function () {
    try {
        Money::fromCents(-1);
    } catch (SharedDomainException $exception) {
        expect($exception->domain)->toBe('shared')
            ->and($exception->errorCode)->toBe('NEGATIVE_MONEY')
            ->and($exception->appCode)->toBe(1002);

        return;
    }

    $this->fail('Expected SharedDomainException was not thrown.');
});

it('multiplies by a non negative factor', function (int $factor, int $expectedCents) {
    expect(Money::fromCents(5000)->multiply($factor)->cents)->toBe($expectedCents);
})->with([
    'zero' => [0, 0],
    'one' => [1, 5000],
    'many' => [3, 15000],
]);

it('rejects a negative factor', function () {
    Money::fromCents(5000)->multiply(-1);
})->throws(SharedDomainException::class, SharedError::NEGATIVE_MONEY->message());

it('keeps the original amount when multiplying', function () {
    $dayPrice = Money::fromCents(5000);

    $dayPrice->multiply(3);

    expect($dayPrice->cents)->toBe(5000);
});

it('considers money with the same cents equal', function () {
    expect(Money::fromCents(5000)->equals(Money::fromCents(5000)))->toBeTrue();
});

it('considers money with different cents not equal', function () {
    expect(Money::fromCents(5000)->equals(Money::fromCents(5001)))->toBeFalse();
});
