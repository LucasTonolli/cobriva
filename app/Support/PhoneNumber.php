<?php

namespace App\Support;

/**
 * Brazilian phone numbers in E.164 (+55DD9XXXXXXXX).
 *
 * WhatsApp may identify a mobile number without the ninth digit (55DDXXXXXXXX),
 * so comparisons consider both forms.
 */
final class PhoneNumber
{
    /**
     * Convert a number typed by the user to E.164.
     *
     * Only the usual punctuation is removed, so any other character stays and
     * fails validation. +55 is added when only the area code and number are given.
     */
    public static function normalize(string $phone): string
    {
        $phone = trim($phone);
        $number = ltrim(preg_replace('/[\s.\-\/()]/', '', $phone) ?? '', '+');

        if (! str_starts_with($phone, '+') && in_array(strlen($number), [10, 11], true)) {
            $number = '55'.$number;
        }

        return '+'.$number;
    }

    /**
     * Determine whether a number in E.164 is a Brazilian mobile number.
     */
    public static function isBrazilianMobile(string $phone): bool
    {
        return preg_match('/^\+55[1-9]{2}9\d{8}$/', $phone) === 1;
    }

    /**
     * Determine whether two numbers are the same, with or without the ninth digit.
     *
     * Accepts numbers with or without the leading + (WhatsApp IDs come without it).
     */
    public static function matches(string $first, string $second): bool
    {
        return array_intersect(self::equivalents($first), self::equivalents($second)) !== [];
    }

    /**
     * Get the E.164 forms that identify the same number.
     *
     * A Brazilian mobile has both the form with and without the ninth digit. Other
     * numbers, landlines included (local number starting with 2 to 5), have one.
     *
     * @return list<string>
     */
    public static function equivalents(string $phone): array
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        if (preg_match('/^55([1-9]{2})9([6-9]\d{7})$/', $digits, $matches) === 1
            || preg_match('/^55([1-9]{2})([6-9]\d{7})$/', $digits, $matches) === 1) {
            return [
                '+55'.$matches[1].'9'.$matches[2],
                '+55'.$matches[1].$matches[2],
            ];
        }

        return ['+'.$digits];
    }
}
