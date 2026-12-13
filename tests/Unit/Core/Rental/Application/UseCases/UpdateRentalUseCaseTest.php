<?php

declare(strict_types=1);

use App\Core\Rental\Application\DTOs\UpdateRentalDTO;
use App\Core\Rental\Application\UseCases\UpdateRentalUseCase;
use App\Core\Rental\Domain\Entity\Rental;
use App\Core\Rental\Domain\Repositories\RentalRepositoryInterface;
use App\Core\Rental\Domain\ValueObjects\RentalPeriod;
use App\Core\Shared\Domain\ValueObjects\Money;
use App\Http\Requests\Rental\UpdateRentalRequest;
use Illuminate\Support\Str;

it('updates a rental successfully', function () {
    $uuid = (string) Str::uuid();
    $request = UpdateRentalRequest::create('/api/rentals/1', 'PUT', [
        'day_price_cents' => 7000,
        'start_date' => '2026-03-10 08:00:00',
        'end_date' => '2026-03-12 08:00:00',
    ]);

    $dto = UpdateRentalDTO::fromRequest($request, $uuid);

    $existingRental = Rental::restore(
        (string) Str::uuid(),
        (string) Str::uuid(),
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2026-03-01 08:00:00', '2026-03-05 08:00:00'),
        1000,
        1500,
        $uuid,
    );

    $repository = Mockery::mock(RentalRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')
        ->with($uuid)
        ->once()
        ->andReturn($existingRental);

    $repository->shouldReceive('update')
        ->once()
        ->andReturnUsing(function (Rental $rental): Rental {
            return $rental;
        });

    $useCase = new UpdateRentalUseCase($repository);
    $result = $useCase->execute($dto);

    expect($result->dayPrice->cents)->toBe(7000)
        ->and($result->period->startDate())->toBe('2026-03-10 08:00:00')
        ->and($result->period->endDate())->toBe('2026-03-12 08:00:00')
        ->and($result->totalPrice()->cents)->toBe(14000)
        ->and($result->initialKm)->toBe(1000)
        ->and($result->finalKm)->toBe(1500)
        ->and($result->uuid)->toBe($existingRental->uuid)
        ->and(Str::isUuid($result->uuid))->toBeTrue();
});

it('keeps the current values of absent fields and recalculates the total', function (
    array $changedFields,
    int $expectedDayPriceCents,
    string $expectedStartDate,
    string $expectedEndDate,
    int $expectedTotalCents,
) {
    $uuid = (string) Str::uuid();
    $request = UpdateRentalRequest::create('/api/rentals/1', 'PUT', $changedFields);
    $dto = UpdateRentalDTO::fromRequest($request, $uuid);

    $existingRental = Rental::restore(
        (string) Str::uuid(),
        (string) Str::uuid(),
        Money::fromCents(5000),
        RentalPeriod::fromStrings('2026-03-01 08:00:00', '2026-03-05 08:00:00'),
        1000,
        1500,
        $uuid,
    );

    $repository = Mockery::mock(RentalRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')->with($uuid)->once()->andReturn($existingRental);
    $repository->shouldReceive('update')->once()->andReturnUsing(static fn (Rental $rental): Rental => $rental);

    $result = (new UpdateRentalUseCase($repository))->execute($dto);

    expect($result->dayPrice->cents)->toBe($expectedDayPriceCents)
        ->and($result->period->startDate())->toBe($expectedStartDate)
        ->and($result->period->endDate())->toBe($expectedEndDate)
        ->and($result->totalPrice()->cents)->toBe($expectedTotalCents);
})->with([
    'only day price' => [['day_price_cents' => 7000], 7000, '2026-03-01 08:00:00', '2026-03-05 08:00:00', 28000],
    'only start date' => [['start_date' => '2026-03-03 08:00:00'], 5000, '2026-03-03 08:00:00', '2026-03-05 08:00:00', 10000],
    'only end date' => [['end_date' => '2026-03-02 09:00:00'], 5000, '2026-03-01 08:00:00', '2026-03-02 09:00:00', 10000],
    'nothing' => [[], 5000, '2026-03-01 08:00:00', '2026-03-05 08:00:00', 20000],
]);

it('propagates exception when rental is not found during update', function () {
    $uuid = (string) Str::uuid();
    $request = UpdateRentalRequest::create('/api/rentals/999', 'PUT', [
        'day_price_cents' => 7000,
    ]);

    $dto = UpdateRentalDTO::fromRequest($request, $uuid);

    $repository = Mockery::mock(RentalRepositoryInterface::class);
    $repository->shouldReceive('findByUuid')
        ->with($uuid)
        ->once()
        ->andThrow(new RuntimeException('Rental not found'));

    $useCase = new UpdateRentalUseCase($repository);

    expect(static fn () => $useCase->execute($dto))
        ->toThrow(RuntimeException::class);
});
