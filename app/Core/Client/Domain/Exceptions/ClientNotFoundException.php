<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Exceptions;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Shared\Domain\NotFoundDomainException;

final class ClientNotFoundException extends ClientDomainException implements NotFoundDomainException
{
    public function __construct()
    {
        parent::__construct(ClientError::NOT_FOUND);
    }
}
