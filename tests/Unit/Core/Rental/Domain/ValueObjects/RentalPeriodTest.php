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

it('expands the period backwards and forwards by the given seconds', function (int $seconds, string $expectedStart, string $expectedEnd) {
    $period = RentalPeriod::fromStrings('2026-01-10 10:00:00', '2026-01-10 12:00:00');

    $expandedPeriod = $period->expandedBy($seconds);

    expect($expandedPeriod->startDate())->toBe($expectedStart)
        ->and($expandedPeriod->endDate())->toBe($expectedEnd);
})->with([
    'zero seconds' => [0, '2026-01-10 10:00:00', '2026-01-10 12:00:00'],
    'one second' => [1, '2026-01-10 09:59:59', '2026-01-10 12:00:01'],
    'two hours' => [7200, '2026-01-10 08:00:00', '2026-01-10 14:00:00'],
    'crossing midnight' => [36000, '2026-01-10 00:00:00', '2026-01-10 22:00:00'],
    'crossing to adjacent days' => [43200, '2026-01-09 22:00:00', '2026-01-11 00:00:00'],
]);

it('keeps the original period unchanged when expanding', function () {
    $period = RentalPeriod::fromStrings('2026-01-10 10:00:00', '2026-01-10 12:00:00');

    $period->expandedBy(7200);

    expect($period->startDate())->toBe('2026-01-10 10:00:00')
        ->and($period->endDate())->toBe('2026-01-10 12:00:00');
});

it('rejects a negative expansion', function () {
    $period = RentalPeriod::fromStrings('2026-01-10 10:00:00', '2026-01-10 12:00:00');

    $period->expandedBy(-1);
})->throws(InvalidArgumentException::class);

it('compares periods by start and end', function (string $otherStart, string $otherEnd, bool $expectedEquality) {
    $period = RentalPeriod::fromStrings('2026-01-10 10:00:00', '2026-01-10 12:00:00');

    expect($period->equals(RentalPeriod::fromStrings($otherStart, $otherEnd)))->toBe($expectedEquality);
})->with([
    'same start and end' => ['2026-01-10 10:00:00', '2026-01-10 12:00:00', true],
    'start one second later' => ['2026-01-10 10:00:01', '2026-01-10 12:00:00', false],
    'end one second later' => ['2026-01-10 10:00:00', '2026-01-10 12:00:01', false],
]);

it('extends the end until a later moment', function (string $moment, string $expectedEnd) {
    $period = RentalPeriod::fromStrings('2030-05-20 10:00:00', '2030-05-22 10:00:00');

    $extended = $period->extendedUntil(new DateTimeImmutable($moment));

    expect($extended->startDate())->toBe('2030-05-20 10:00:00')
        ->and($extended->endDate())->toBe($expectedEnd);
})->with([
    'moment before the end keeps the end' => ['2030-05-21 09:00:00 UTC', '2030-05-22 10:00:00'],
    'moment equal to the end keeps the end' => ['2030-05-22 10:00:00 UTC', '2030-05-22 10:00:00'],
    'moment one second after the end' => ['2030-05-22 10:00:01 UTC', '2030-05-22 10:00:01'],
    'moment in another timezone is converted to UTC' => ['2030-05-22 08:00:00 -03:00', '2030-05-22 11:00:00'],
]);
