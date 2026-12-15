<?php

use App\Support\PhoneNumber;

test('numbers are normalized to E.164', function (string $input, string $expected) {
    expect(PhoneNumber::normalize($input))->toBe($expected);
})->with([
    'masked mobile' => ['(11) 91234-5678', '+5511912345678'],
    'digits only' => ['11912345678', '+5511912345678'],
    'with country code' => ['+55 (11) 91234-5678', '+5511912345678'],
    'landline digits' => ['1131234567', '+551131234567'],
    'foreign number kept' => ['+1 415-555-2671', '+14155552671'],
    'surrounding spaces' => ['  11 91234 5678 ', '+5511912345678'],
]);

test('only Brazilian mobile numbers in E.164 are accepted', function (string $phone, bool $expected) {
    expect(PhoneNumber::isBrazilianMobile($phone))->toBe($expected);
})->with([
    'mobile' => ['+5511912345678', true],
    'without plus' => ['5511912345678', false],
    'without ninth digit' => ['+551112345678', false],
    'landline' => ['+551131234567', false],
    'area code starting with 0' => ['+5501912345678', false],
    'foreign' => ['+14155552671', false],
]);

test('numbers match with or without the ninth digit', function (string $first, string $second, bool $expected) {
    expect(PhoneNumber::matches($first, $second))->toBe($expected)
        ->and(PhoneNumber::matches($second, $first))->toBe($expected);
})->with([
    'same number' => ['+5511987654321', '+5511987654321', true],
    'WhatsApp ID without plus' => ['+5511987654321', '5511987654321', true],
    'WhatsApp ID without the ninth digit' => ['+5511987654321', '551187654321', true],
    'both without the ninth digit' => ['551187654321', '+551187654321', true],
    'different area code' => ['+5511987654321', '552187654321', false],
    'different number' => ['+5511987654321', '+5511987654322', false],
    'landline does not gain the ninth digit' => ['+551131234567', '+5511931234567', false],
    'mobile starting with 1 has no form without the ninth digit' => ['+5511912345678', '+551112345678', false],
    'foreign numbers' => ['+14155552671', '14155552671', true],
]);

test('a mobile number has the forms with and without the ninth digit', function () {
    expect(PhoneNumber::equivalents('551187654321'))->toBe(['+5511987654321', '+551187654321'])
        ->and(PhoneNumber::equivalents('+551131234567'))->toBe(['+551131234567']);
});
