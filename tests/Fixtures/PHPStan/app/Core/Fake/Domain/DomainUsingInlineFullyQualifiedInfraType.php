<?php

declare(strict_types=1);

namespace Tests\Fixtures\PHPStan\app\Core\Fake\Domain;

final class DomainUsingInlineFullyQualifiedInfraType
{
    public function lock(\App\Core\Rental\Infra\Locks\EloquentCarLock $carLock): void {}
}
