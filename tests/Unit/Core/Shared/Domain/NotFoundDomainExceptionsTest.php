<?php

declare(strict_types=1);

use App\Core\Car\Domain\Exceptions\BrandNotFoundException;
use App\Core\Car\Domain\Exceptions\CarModelNotFoundException;
use App\Core\Car\Domain\Exceptions\CarNotFoundException;
use App\Core\Client\Domain\Exceptions\ClientNotFoundException;
use App\Core\Rental\Domain\Exceptions\RentalNotFoundException;
use App\Core\Shared\Domain\DomainException;
use App\Core\Shared\Domain\NotFoundDomainException;

it('describes the missing resource as a not found domain error', function (
    DomainException $exception,
    string $expectedDomain,
    int $expectedAppCode,
    string $expectedMessage,
) {
    expect($exception)->toBeInstanceOf(NotFoundDomainException::class)
        ->and($exception->domain)->toBe($expectedDomain)
        ->and($exception->errorCode)->toBe('NOT_FOUND')
        ->and($exception->appCode)->toBe($expectedAppCode)
        ->and($exception->getMessage())->toBe($expectedMessage);
})->with([
    'brand' => [fn () => new BrandNotFoundException(), 'brand', 4005, 'Brand not found'],
    'car model' => [fn () => new CarModelNotFoundException(), 'car_model', 5004, 'Car model not found'],
    'car' => [fn () => new CarNotFoundException(), 'car', 6008, 'Car not found'],
    'rental' => [fn () => new RentalNotFoundException(), 'rental', 7017, 'Rental not found'],
    'client' => [fn () => new ClientNotFoundException(), 'client', 8010, 'Client not found'],
]);
