<?php

use App\Support\PixPayload;

const PIX_RANDOM_KEY = '123e4567-e12b-12d1-a456-426655440000';

/**
 * Get the value of a top-level field of a payload.
 */
function pixField(string $payload, string $id): ?string
{
    $position = 0;

    while ($position < strlen($payload)) {
        $fieldId = substr($payload, $position, 2);
        $length = (int) substr($payload, $position + 2, 2);

        if ($fieldId === $id) {
            return substr($payload, $position + 4, $length);
        }

        $position += 4 + $length;
    }

    return null;
}

test('the CRC16 matches known reference values', function (string $data, string $expected) {
    expect(PixPayload::crc16($data))->toBe($expected);
})->with([
    'CCITT-FALSE check value' => ['123456789', '29B1'],
    'Banco Central BR Code manual example' => [
        '00020126580014br.gov.bcb.pix0136123e4567-e12b-12d1-a456-4266554400005204000053039865802BR5913Fulano de Tal6008BRASILIA62070503***6304',
        '1D3D',
    ],
]);

test('the payload has the fields in order with their lengths', function (string $key, string $accountField) {
    $payload = PixPayload::generate($key, 'Fulano de Tal', 'BRASILIA', 1050, 'COB123');

    $expected = '000201'
        .$accountField
        .'52040000'
        .'5303986'
        .'540510.50'
        .'5802BR'
        .'5913Fulano de Tal'
        .'6008BRASILIA'
        .'62100506COB123'
        .'6304';

    expect($payload)->toBe($expected.PixPayload::crc16($expected));
})->with([
    'random key' => [PIX_RANDOM_KEY, '26580014br.gov.bcb.pix0136'.PIX_RANDOM_KEY],
    'phone key' => ['+5511912345678', '26360014br.gov.bcb.pix0114+5511912345678'],
]);

test('the payload ends with the CRC16 of the rest', function () {
    $payload = PixPayload::generate('fulano@example.com', 'Fulano', 'Curitiba', 2500, 'ABC');

    expect(substr($payload, -8, 4))->toBe('6304')
        ->and(substr($payload, -4))->toBe(PixPayload::crc16(substr($payload, 0, -4)));
});

test('the amount in cents becomes reais with two decimals', function (int $cents, string $expected) {
    $payload = PixPayload::generate(PIX_RANDOM_KEY, 'Fulano', 'Curitiba', $cents, 'ABC');

    expect(pixField($payload, '54'))->toBe($expected);
})->with([
    'one cent' => [1, '0.01'],
    'with cents' => [1050, '10.50'],
    'round thousand' => [100000, '1000.00'],
]);

test('amounts that are not positive are rejected', function (int $cents) {
    PixPayload::generate(PIX_RANDOM_KEY, 'Fulano', 'Curitiba', $cents, 'ABC');
})->with([
    'zero' => [0],
    'negative' => [-100],
])->throws(InvalidArgumentException::class);

test('accents and symbols are removed from the name and the city', function (string $name, string $city, string $expectedName, string $expectedCity) {
    $payload = PixPayload::generate(PIX_RANDOM_KEY, $name, $city, 100, 'ABC');

    expect(pixField($payload, '59'))->toBe($expectedName)
        ->and(pixField($payload, '60'))->toBe($expectedCity);
})->with([
    'accents' => ['João Conceição', 'São Paulo', 'Joao Conceicao', 'Sao Paulo'],
    'uppercase accents' => ['ÂNGELA ÉRICA', 'MACEIÓ', 'ANGELA ERICA', 'MACEIO'],
    'symbols' => ["Ana D'Ávila & Cia.", 'Gov. Valadares', 'Ana DAvila Cia.', 'Gov. Valadares'],
    'repeated and surrounding spaces' => ['  Ana   Maria  ', "Rio\tBranco", 'Ana Maria', 'Rio Branco'],
]);

test('name and city are cut to the BR Code limits', function () {
    $payload = PixPayload::generate(PIX_RANDOM_KEY, 'Maria Aparecida dos Santos Oliveira', 'São José dos Campos', 100, 'ABC');

    expect(pixField($payload, '59'))->toBe('Maria Aparecida dos Santo')
        ->and(pixField($payload, '60'))->toBe('Sao Jose dos Ca');
});

test('a name or city without valid characters is rejected', function (string $name, string $city) {
    PixPayload::generate(PIX_RANDOM_KEY, $name, $city, 100, 'ABC');
})->with([
    'empty name' => ['', 'Curitiba'],
    'only symbols in the city' => ['Fulano', '***'],
])->throws(InvalidArgumentException::class);

test('a key with 77 characters fills the account field up to 99', function () {
    $key = str_repeat('a', 65).'@example.com';

    $payload = PixPayload::generate($key, 'Fulano', 'Curitiba', 100, 'ABC');

    expect(strlen($key))->toBe(77)
        ->and(substr($payload, 6, 4))->toBe('2699')
        ->and(pixField($payload, '26'))->toBe('0014br.gov.bcb.pix0177'.$key);
});

test('keys that are empty or longer than 77 characters are rejected', function (string $key) {
    PixPayload::generate($key, 'Fulano', 'Curitiba', 100, 'ABC');
})->with([
    'empty' => [''],
    '78 characters' => [str_repeat('a', 66).'@example.com'],
])->throws(InvalidArgumentException::class);

test('a txid with up to 25 alphanumeric characters is accepted', function () {
    $txid = str_repeat('A1', 12).'Z';

    $payload = PixPayload::generate(PIX_RANDOM_KEY, 'Fulano', 'Curitiba', 100, $txid);

    expect(pixField($payload, '62'))->toBe('0525'.$txid);
});

test('invalid txids are rejected', function (string $txid) {
    PixPayload::generate(PIX_RANDOM_KEY, 'Fulano', 'Curitiba', 100, $txid);
})->with([
    'empty' => [''],
    '26 characters' => [str_repeat('A', 26)],
    'with a symbol' => ['COB-123'],
    'reserved value' => ['***'],
])->throws(InvalidArgumentException::class);
