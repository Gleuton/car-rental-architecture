<?php

declare(strict_types=1);

namespace App\Core\Client\Domain\Exceptions;

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Shared\Domain\DomainException;

class ClientDomainException extends DomainException
{
    public function __construct(ClientError $error)
    {
        parent::__construct(
            domain: 'client',
            errorCode: $error->name,
            appCode: $error->value,
            message: $error->message()
        );
    }
}
