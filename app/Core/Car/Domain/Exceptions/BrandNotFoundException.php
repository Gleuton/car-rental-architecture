<?php

declare(strict_types=1);

namespace App\Core\Car\Domain\Exceptions;

use App\Core\Car\Domain\Errors\BrandError;
use App\Core\Shared\Domain\NotFoundDomainException;

final class BrandNotFoundException extends BrandDomainException implements NotFoundDomainException
{
    public function __construct()
    {
        parent::__construct(BrandError::NOT_FOUND);
    }
}
