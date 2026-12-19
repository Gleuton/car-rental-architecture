<?php

declare(strict_types=1);

namespace App\Core\Shared\Domain\Storage;

final class DomainFile
{
    private const string GENERIC_BINARY_EXTENSION = 'bin';

    public function __construct(
        public readonly string $name,
        public readonly string $mimeType,
        public readonly string $content
    ) {}

    public function extension(): string
    {
        $extension = pathinfo($this->name, PATHINFO_EXTENSION);

        if ($extension === '') {
            return self::GENERIC_BINARY_EXTENSION;
        }

        return strtolower($extension);
    }

    public function renamedTo(string $name): self
    {
        return new self($name, $this->mimeType, $this->content);
    }
}
