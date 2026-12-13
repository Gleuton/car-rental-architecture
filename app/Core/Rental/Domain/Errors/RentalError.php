<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Errors;

enum RentalError: int
{
    case INVALID_DATE_FORMAT = 7001;
    case INVALID_DATE_INTERVAL = 7002;
    case INVALID_INITIAL_KM = 7004;
    case INVALID_FINAL_KM = 7005;
    case FINAL_KM_LESS_THAN_INITIAL = 7006;
    case CAR_NOT_FOUND = 7007;
    case CLIENT_NOT_FOUND = 7008;
    case CAR_UNAVAILABLE = 7009;
    case CAR_ALREADY_RENTED_IN_PERIOD = 7010;
    case CANNOT_PICK_UP = 7011;
    case CANNOT_RETURN = 7012;
    case CANNOT_CANCEL = 7013;
    case CANNOT_EDIT = 7014;
    case CANNOT_DELETE_ACTIVE = 7015;
    case DRIVER_LICENSE_EXPIRED = 7016;
    case NOT_FOUND = 7017;

    public function message(): string
    {
        return match ($this) {
            self::INVALID_DATE_FORMAT => 'Date must be in format Y-m-d H:i:s',
            self::INVALID_DATE_INTERVAL => 'Start date must be before or equal to end date',
            self::INVALID_INITIAL_KM => 'Initial km must be greater than or equal to zero',
            self::INVALID_FINAL_KM => 'Final km must be greater than or equal to zero',
            self::FINAL_KM_LESS_THAN_INITIAL => 'Final km must be greater than or equal to initial km',
            self::CAR_NOT_FOUND => 'Car not found',
            self::CLIENT_NOT_FOUND => 'Client not found',
            self::CAR_UNAVAILABLE => 'Car is not available for rental',
            self::CAR_ALREADY_RENTED_IN_PERIOD => 'Car is already rented or in preparation in this period (minimum 2 hours between rentals)',
            self::CANNOT_PICK_UP => 'Only reserved rentals can be picked up',
            self::CANNOT_RETURN => 'Only active rentals can be returned',
            self::CANNOT_CANCEL => 'Only reserved rentals can be canceled',
            self::CANNOT_EDIT => 'Only reserved rentals can be edited',
            self::CANNOT_DELETE_ACTIVE => 'Active rentals cannot be deleted',
            self::DRIVER_LICENSE_EXPIRED => 'Client driver license is expired',
            self::NOT_FOUND => 'Rental not found',
        };
    }
}
