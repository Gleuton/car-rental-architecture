<?php

declare(strict_types=1);

use App\Core\Client\Domain\Errors\ClientError;
use App\Core\Client\Domain\Exceptions\ClientDomainException;
use App\Core\Client\Domain\ValueObjects\Cpf;

it('keeps only the digits of a valid cpf', function (string $input, string $expectedDigits) {
    $cpf = Cpf::fromString($input);

    expect($cpf->value)->toBe($expectedDigits);
})->with([
    'with mask' => ['529.982.247-25', '52998224725'],
    'without mask' => ['52998224725', '52998224725'],
    'surrounded by spaces' => ['  111.444.777-35  ', '11144477735'],
    'first check digit zero' => ['100.000.001-08', '10000000108'],
    'second check digit zero' => ['100.000.002-80', '10000000280'],
    'both check digits zero' => ['987.654.321-00', '98765432100'],
    'check digit nine from remainder two' => ['123.456.789-09', '12345678909'],
]);

it('rejects a cpf with a wrong check digit', function (string $input) {
    Cpf::fromString($input);
})->with([
    'first check digit wrong' => '529.982.247-35',
    'second check digit wrong' => '529.982.247-26',
    'first check digit zero expected but one given' => '100.000.001-18',
    'second check digit zero expected but one given' => '100.000.002-81',
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_CPF->message(),
    ClientError::INVALID_CPF->value,
);

it('rejects a cpf without exactly eleven digits', function (string $input) {
    Cpf::fromString($input);
})->with([
    'empty' => '',
    'letters only' => 'abc.def.ghi-jk',
    'ten digits' => '5299822472',
    'twelve digits' => '529982247250',
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_CPF->message(),
    ClientError::INVALID_CPF->value,
);

it('rejects a cpf with all digits equal', function (string $input) {
    Cpf::fromString($input);
})->with([
    'zeros' => '000.000.000-00',
    'ones' => '111.111.111-11',
    'nines' => '999.999.999-99',
])->throws(
    ClientDomainException::class,
    ClientError::INVALID_CPF->message(),
    ClientError::INVALID_CPF->value,
);

it('compares cpfs by their digits', function () {
    $masked = Cpf::fromString('529.982.247-25');

    expect($masked->equals(Cpf::fromString('52998224725')))->toBeTrue()
        ->and($masked->equals(Cpf::fromString('111.444.777-35')))->toBeFalse();
});
