<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Exceptions;

use App\Core\Car\Domain\Errors\CarError;
use App\Core\Shared\Domain\NotFoundDomainException;

final class CarNotFoundException extends CarDomainException implements NotFoundDomainException
{
    public function __construct()
    {
        parent::__construct(CarError::NOT_FOUND);
    }
}
