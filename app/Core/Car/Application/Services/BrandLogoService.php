<?php

declare(strict_types=1);

namespace App\Core\Car\Application\Services;

use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Storage\DomainFile;
use App\Core\Shared\Domain\Storage\FileStorageInterface;
use App\Core\Shared\Domain\Text\SlugGeneratorInterface;

class BrandLogoService
{
    private const string LOGO_FOLDER = 'brands';

    private const int RANDOM_SUFFIX_BYTES = 3;

    public function __construct(
        private FileStorageInterface $storage,
        private ClockInterface $clock,
        private SlugGeneratorInterface $slugGenerator,
    ) {}

    public function upload(DomainFile $logo, string $brandName): string
    {
        $namedLogo = $logo->renamedTo($this->logoFileName($logo, $brandName));

        return $this->storage->upload($namedLogo, self::LOGO_FOLDER)->path;
    }

    public function delete(string $path): void
    {
        $this->storage->delete($path);
    }

    public function replace(DomainFile $newLogo, string $oldPath, string $brandName): string
    {
        $newPath = $this->upload($newLogo, $brandName);
        $this->delete($oldPath);

        return $newPath;
    }

    private function logoFileName(DomainFile $logo, string $brandName): string
    {
        $uploadMoment = $this->clock->now()->format('YmdHis');
        $brandSlug = $this->slugGenerator->slugify($brandName);
        $randomSuffix = bin2hex(random_bytes(self::RANDOM_SUFFIX_BYTES));

        return "{$uploadMoment}-{$brandSlug}-{$randomSuffix}.{$logo->extension()}";
    }
}
