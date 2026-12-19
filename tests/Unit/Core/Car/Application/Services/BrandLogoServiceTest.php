<?php

declare(strict_types=1);

use App\Core\Car\Application\Services\BrandLogoService;
use App\Core\Shared\Domain\Clock\ClockInterface;
use App\Core\Shared\Domain\Storage\DomainFile;
use App\Core\Shared\Domain\Storage\FileStorageInterface;
use App\Core\Shared\Domain\Storage\StoredFile;
use App\Core\Shared\Domain\Text\SlugGeneratorInterface;

const BRAND_LOGO_NAME_PATTERN = '/^20260315103000-land-rover-[a-f0-9]{6}\.png$/';

beforeEach(function () {
    $this->storage = Mockery::mock(FileStorageInterface::class);
    $clock = Mockery::mock(ClockInterface::class);
    $clock->shouldReceive('now')->andReturn(new DateTimeImmutable('2026-03-15 10:30:00'));
    $slugGenerator = Mockery::mock(SlugGeneratorInterface::class);
    $slugGenerator->shouldReceive('slugify')->with('Land Rover')->andReturn('land-rover');

    $this->service = new BrandLogoService($this->storage, $clock, $slugGenerator);
    $this->logo = new DomainFile('LOGO.PNG', 'image/png', 'logo-content');
});

it('stores the logo in the brands folder named after the upload moment, the brand and a random suffix', function () {
    $this->storage->shouldReceive('upload')
        ->once()
        ->with(Mockery::on(static fn (DomainFile $storedLogo): bool => preg_match(BRAND_LOGO_NAME_PATTERN, $storedLogo->name) === 1
            && $storedLogo->mimeType === 'image/png'
            && $storedLogo->content === 'logo-content'), 'brands')
        ->andReturn(new StoredFile('brands/stored.png', ''));

    expect($this->service->upload($this->logo, 'Land Rover'))->toBe('brands/stored.png');
});

it('gives each stored logo a different name', function () {
    $storedNames = [];
    $this->storage->shouldReceive('upload')
        ->twice()
        ->andReturnUsing(static function (DomainFile $storedLogo) use (&$storedNames): StoredFile {
            $storedNames[] = $storedLogo->name;

            return new StoredFile('brands/'.$storedLogo->name, '');
        });

    $this->service->upload($this->logo, 'Land Rover');
    $this->service->upload($this->logo, 'Land Rover');

    expect($storedNames[0])->not->toBe($storedNames[1]);
});

it('deletes a logo', function () {
    $this->storage->shouldReceive('delete')->once()->with('brands/fiat.png');

    $this->service->delete('brands/fiat.png');
});

it('stores the new logo before deleting the old one when replacing it', function () {
    $steps = [];
    $this->storage->shouldReceive('upload')
        ->once()
        ->with(Mockery::on(static fn (DomainFile $storedLogo): bool => preg_match(BRAND_LOGO_NAME_PATTERN, $storedLogo->name) === 1), 'brands')
        ->andReturnUsing(static function () use (&$steps): StoredFile {
            $steps[] = 'upload';

            return new StoredFile('brands/stored.png', '');
        });
    $this->storage->shouldReceive('delete')
        ->once()
        ->with('brands/old.png')
        ->andReturnUsing(static function () use (&$steps): bool {
            $steps[] = 'delete';

            return true;
        });

    $newPath = $this->service->replace($this->logo, 'brands/old.png', 'Land Rover');

    expect($newPath)->toBe('brands/stored.png')
        ->and($steps)->toBe(['upload', 'delete']);
});
