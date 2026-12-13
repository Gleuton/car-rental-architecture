<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Exceptions;

use App\Core\Car\Domain\Errors\CarModelError;
use App\Core\Shared\Domain\NotFoundDomainException;

final class CarModelNotFoundException extends CarModelDomainException implements NotFoundDomainException
{
    public function __construct()
    {
        parent::__construct(CarModelError::NOT_FOUND);
    }
}
