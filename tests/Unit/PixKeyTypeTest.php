<?php

use App\Enums\PixKeyType;

test('keys are normalized to the canonical format of their type', function (PixKeyType $type, string $typed, string $canonical) {
    expect($type->normalize($typed))->toBe($canonical);
})->with([
    'formatted CPF' => [PixKeyType::Cpf, '529.982.247-25', '52998224725'],
    'formatted CNPJ' => [PixKeyType::Cnpj, '11.222.333/0001-81', '11222333000181'],
    'lowercase alphanumeric CNPJ' => [PixKeyType::Cnpj, '12.abc.345/01de-35', '12ABC34501DE35'],
    'uppercase e-mail' => [PixKeyType::Email, ' Fulano@Example.COM ', 'fulano@example.com'],
    'phone without country code' => [PixKeyType::Phone, '(11) 91234-5678', '+5511912345678'],
    'phone with country code' => [PixKeyType::Phone, '+55 11 91234-5678', '+5511912345678'],
    'CPF typed with a letter keeps it' => [PixKeyType::Cpf, '529.982.247-2x', '5299822472x'],
    'uppercase random key' => [PixKeyType::Random, '123E4567-E89B-12D3-A456-426614174000', '123e4567-e89b-12d3-a456-426614174000'],
]);

test('valid keys are accepted', function (PixKeyType $type, string $key) {
    expect($type->isValid($key))->toBeTrue();
})->with([
    'CPF' => [PixKeyType::Cpf, '52998224725'],
    'CPF with check digit zero' => [PixKeyType::Cpf, '11144477735'],
    'numeric CNPJ' => [PixKeyType::Cnpj, '11222333000181'],
    'alphanumeric CNPJ' => [PixKeyType::Cnpj, '12ABC34501DE35'],
    'e-mail' => [PixKeyType::Email, 'fulano@example.com'],
    'mobile phone' => [PixKeyType::Phone, '+5511912345678'],
    'random key' => [PixKeyType::Random, '123e4567-e89b-12d3-a456-426614174000'],
]);

test('invalid keys are rejected', function (PixKeyType $type, string $key) {
    expect($type->isValid($key))->toBeFalse();
})->with([
    'CPF with wrong check digit' => [PixKeyType::Cpf, '52998224724'],
    'CPF with repeated digits' => [PixKeyType::Cpf, '11111111111'],
    'CPF too short' => [PixKeyType::Cpf, '5299822472'],
    'CNPJ with wrong check digit' => [PixKeyType::Cnpj, '11222333000182'],
    'alphanumeric CNPJ with wrong check digit' => [PixKeyType::Cnpj, '12ABC34501DE36'],
    'CNPJ with letter in the check digits' => [PixKeyType::Cnpj, '12ABC34501DE3A'],
    'CNPJ with repeated digits' => [PixKeyType::Cnpj, '00000000000000'],
    'e-mail without domain' => [PixKeyType::Email, 'fulano@'],
    'foreign phone' => [PixKeyType::Phone, '+14155552671'],
    'landline phone' => [PixKeyType::Phone, '+551132345678'],
    'mobile phone without the ninth digit' => [PixKeyType::Phone, '+55118123456'],
    'phone without area code' => [PixKeyType::Phone, '+5591234567'],
    'phone with invalid area code' => [PixKeyType::Phone, '+5501912345678'],
    'random key without dashes' => [PixKeyType::Random, '123e4567e89b12d3a456426614174000'],
    'random key with invalid character' => [PixKeyType::Random, '123e4567-e89b-12d3-a456-42661417400g'],
]);
