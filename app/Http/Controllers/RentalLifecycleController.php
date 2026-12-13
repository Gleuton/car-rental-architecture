<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Rental\Application\DTOs\RentalUuidDTO;
use App\Core\Rental\Application\UseCases\PickUpCarUseCase;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Http\Resources\RentalResource;
use Illuminate\Http\JsonResponse;

class RentalLifecycleController extends Controller
{
    public function __construct(
        private readonly PickUpCarUseCase $pickUpCarUseCase,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function pickUp(string $rental): JsonResponse
    {
        $activeRental = $this->pickUpCarUseCase->execute(RentalUuidDTO::fromUuid($rental));

        return response()->json(['data' => RentalResource::toArray($activeRental)]);
    }
}
