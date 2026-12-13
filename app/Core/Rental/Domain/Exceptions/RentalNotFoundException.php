<?php

declare(strict_types=1);

namespace App\Core\Rental\Domain\Exceptions;

use App\Core\Rental\Domain\Errors\RentalError;
use App\Core\Shared\Domain\NotFoundDomainException;

final class RentalNotFoundException extends RentalDomainException implements NotFoundDomainException
{
    public function __construct()
    {
        parent::__construct(RentalError::NOT_FOUND);
    }
}
