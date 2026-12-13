<?php

declare(strict_types=1);

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;

it('creates a period from valid date strings', function () {
    $period = RentalPeriod::fromStrings('2026-01-10 10:00:00', '2026-01-12 10:00:00');

    expect($period->startDate())->toBe('2026-01-10 10:00:00')
        ->and($period->endDate())->toBe('2026-01-12 10:00:00');
});

it('rejects an invalid start date', function (string $invalidDate) {
    RentalPeriod::fromStrings($invalidDate, '2026-01-12 10:00:00');
})->with([
    'date without time' => '2026-01-10',
    'brazilian format' => '10/01/2026 10:00:00',
    'trailing characters' => '2026-01-10 10:00:00x',
    'empty string' => '',
])->throws(
    RentalDomainException::class,
    RentalError::INVALID_DATE_FORMAT->message(),
    RentalError::INVALID_DATE_FORMAT->value
);

it('rejects an invalid end date', function (string $invalidDate) {
    RentalPeriod::fromStrings('2026-01-10 10:00:00', $invalidDate);
})->with([
    'date without time' => '2026-01-12',
    'brazilian format' => '12/01/2026 10:00:00',
    'trailing characters' => '2026-01-12 10:00:00x',
    'empty string' => '',
])->throws(
    RentalDomainException::class,
    RentalError::INVALID_DATE_FORMAT->message(),
    RentalError::INVALID_DATE_FORMAT->value
);

it('rejects a semantically invalid date', function () {
    RentalPeriod::fromStrings('2026-02-28 10:00:00', '2026-02-30 10:00:00');
})->throws(
    RentalDomainException::class,
    RentalError::INVALID_DATE_FORMAT->message(),
    RentalError::INVALID_DATE_FORMAT->value
);

it('rejects an end date one second before the start date', function () {
    RentalPeriod::fromStrings('2026-01-10 10:00:00', '2026-01-10 09:59:59');
})->throws(
    RentalDomainException::class,
    RentalError::INVALID_DATE_INTERVAL->message(),
    RentalError::INVALID_DATE_INTERVAL->value
);

it('accepts an end date equal to the start date', function () {
    $period = RentalPeriod::fromStrings('2026-01-10 10:00:00', '2026-01-10 10:00:00');

    expect($period->endDate())->toBe('2026-01-10 10:00:00');
});

it('counts every started day with a minimum of one', function (string $endDate, int $expectedDays) {
    $period = RentalPeriod::fromStrings('2026-01-10 10:00:00', $endDate);

    expect($period->days())->toBe($expectedDays);
})->with([
    'zero seconds' => ['2026-01-10 10:00:00', 1],
    'one second' => ['2026-01-10 10:00:01', 1],
    'one second short of a day' => ['2026-01-11 09:59:59', 1],
    'exactly one day' => ['2026-01-11 10:00:00', 1],
    'one day and one second' => ['2026-01-11 10:00:01', 2],
    'one day and twenty three hours' => ['2026-01-12 09:00:00', 2],
    'exactly two days' => ['2026-01-12 10:00:00', 2],
    'exactly ten days' => ['2026-01-20 10:00:00', 10],
]);

it('counts days in utc regardless of the default timezone', function () {
    $originalTimezone = date_default_timezone_get();
    date_default_timezone_set('America/New_York');

    try {
        $period = RentalPeriod::fromStrings('2026-03-07 12:00:00', '2026-03-08 12:30:00');

        expect($period->days())->toBe(2);
    } finally {
        date_default_timezone_set($originalTimezone);
    }
});
