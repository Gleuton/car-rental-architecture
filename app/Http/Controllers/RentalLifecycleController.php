<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Core\Rental\Application\DTOs\RentalUuidDTO;
use App\Core\Rental\Application\DTOs\ReturnCarDTO;
use App\Core\Rental\Application\UseCases\CancelRentalUseCase;
use App\Core\Rental\Application\UseCases\PickUpCarUseCase;
use App\Core\Rental\Application\UseCases\ReturnCarUseCase;
use App\Core\Rental\Domain\Exceptions\RentalDomainException;
use App\Http\Requests\Rental\ReturnCarRequest;
use App\Http\Resources\RentalResource;
use Illuminate\Http\JsonResponse;

class RentalLifecycleController extends Controller
{
    public function __construct(
        private readonly PickUpCarUseCase $pickUpCarUseCase,
        private readonly ReturnCarUseCase $returnCarUseCase,
        private readonly CancelRentalUseCase $cancelRentalUseCase,
    ) {}

    /**
     * @throws RentalDomainException
     */
    public function pickUp(string $rental): JsonResponse
    {
        $activeRental = $this->pickUpCarUseCase->execute(RentalUuidDTO::fromUuid($rental));

        return response()->json(['data' => RentalResource::toArray($activeRental)]);
    }

    /**
     * @throws RentalDomainException
     */
    public function returnCar(string $rental, ReturnCarRequest $request): JsonResponse
    {
        $returnedRental = $this->returnCarUseCase->execute(ReturnCarDTO::fromRequest($rental, $request));

        return response()->json(['data' => RentalResource::toArray($returnedRental)]);
    }

    /**
     * @throws RentalDomainException
     */
    public function cancel(string $rental): JsonResponse
    {
        $canceledRental = $this->cancelRentalUseCase->execute(RentalUuidDTO::fromUuid($rental));

        return response()->json(['data' => RentalResource::toArray($canceledRental)]);
    }
}
