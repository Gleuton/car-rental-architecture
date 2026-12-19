<?php

declare(strict_types=1);

namespace App\Http\Requests\Concerns;

use App\Core\Shared\Domain\Storage\DomainFile;
use App\Core\Shared\Infra\Adapters\LaravelUploadedFileAdapter;
use Illuminate\Http\UploadedFile;
use UnexpectedValueException;

trait BuildsDomainFiles
{
    protected function requiredDomainFile(string $field): DomainFile
    {
        return $this->optionalDomainFile($field)
            ?? throw new UnexpectedValueException("The {$field} upload is missing.");
    }

    protected function optionalDomainFile(string $field): ?DomainFile
    {
        $uploadedFile = $this->file($field);

        if (! $uploadedFile instanceof UploadedFile) {
            return null;
        }

        return LaravelUploadedFileAdapter::adapt($uploadedFile);
    }
}
