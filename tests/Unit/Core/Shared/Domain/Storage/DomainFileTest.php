<?php

declare(strict_types=1);

use App\Core\Shared\Domain\Storage\DomainFile;

it('reads the extension from the file name in lowercase', function (string $fileName, string $expectedExtension) {
    $file = new DomainFile($fileName, 'image/png', 'binary-content');

    expect($file->extension())->toBe($expectedExtension);
})->with([
    'lowercase extension' => ['logo.png', 'png'],
    'uppercase extension' => ['LOGO.JPG', 'jpg'],
    'only the last extension counts' => ['logo.backup.gif', 'gif'],
]);

it('falls back to a generic binary extension when the name has none', function () {
    $file = new DomainFile('logo', 'image/png', 'binary-content');

    expect($file->extension())->toBe('bin');
});

it('renames the file keeping its type and content', function () {
    $file = new DomainFile('logo.png', 'image/png', 'binary-content');

    $renamedFile = $file->renamedTo('20260315103000-fiat-a1b2c3.png');

    expect($renamedFile->name)->toBe('20260315103000-fiat-a1b2c3.png')
        ->and($renamedFile->mimeType)->toBe('image/png')
        ->and($renamedFile->content)->toBe('binary-content')
        ->and($file->name)->toBe('logo.png');
});
