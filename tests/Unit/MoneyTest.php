<?php

use App\Support\Money;

test('amounts in cents are formatted as Brazilian reais', function (int $cents, string $expected) {
    expect(Money::format($cents))->toBe($expected);
})->with([
    'zero' => [0, 'R$ 0,00'],
    'cents only' => [5, 'R$ 0,05'],
    'whole reais' => [15000, 'R$ 150,00'],
    'thousands separator' => [123456, 'R$ 1.234,56'],
    'millions' => [123456789, 'R$ 1.234.567,89'],
]);
