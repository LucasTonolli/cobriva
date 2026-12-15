<?php

namespace App\Enums;

/**
 * Pix key types (DICT) and the canonical format of each one in the BR Code.
 */
enum PixKeyType: string
{
    case Cpf = 'cpf';
    case Cnpj = 'cnpj';
    case Email = 'email';
    case Phone = 'phone';
    case Random = 'random';

    /**
     * Get the label shown in the interface.
     */
    public function label(): string
    {
        return match ($this) {
            self::Cpf => __('CPF'),
            self::Cnpj => __('CNPJ'),
            self::Email => __('E-mail'),
            self::Phone => __('Mobile phone'),
            self::Random => __('Random key'),
        };
    }

    /**
     * Get the validation message for a key that is not valid for this type.
     */
    public function invalidMessage(): string
    {
        return match ($this) {
            self::Cpf => __('Enter a valid CPF.'),
            self::Cnpj => __('Enter a valid CNPJ.'),
            self::Email => __('Enter a valid e-mail.'),
            self::Phone => __('Enter a Brazilian mobile number with area code.'),
            self::Random => __('Enter a valid random key.'),
        };
    }

    /**
     * Convert a key typed by the user to the canonical format of the type.
     *
     * CPF, CNPJ and phone lose only their usual punctuation, so any other character
     * stays and fails validation. The phone becomes E.164 (+55 added when only the
     * area code and number are given), and e-mail and random keys are lowercased.
     */
    public function normalize(string $key): string
    {
        $key = trim($key);

        return match ($this) {
            self::Cpf => self::stripPunctuation($key),
            self::Cnpj => strtoupper(self::stripPunctuation($key)),
            self::Email, self::Random => mb_strtolower($key),
            self::Phone => self::normalizePhone($key),
        };
    }

    /**
     * Determine whether a key in canonical format is valid for this type.
     */
    public function isValid(string $key): bool
    {
        return match ($this) {
            self::Cpf => self::isValidCpf($key),
            self::Cnpj => self::isValidCnpj($key),
            self::Email => filter_var($key, FILTER_VALIDATE_EMAIL) !== false,
            self::Phone => preg_match('/^\+55[1-9]{2}9\d{8}$/', $key) === 1,
            self::Random => preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $key) === 1,
        };
    }

    /**
     * Get the options for a select input.
     *
     * @return list<array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(
            fn (self $type): array => ['value' => $type->value, 'label' => $type->label()],
            self::cases(),
        );
    }

    private static function stripPunctuation(string $key): string
    {
        return preg_replace('/[\s.\-\/()]/', '', $key) ?? '';
    }

    private static function normalizePhone(string $key): string
    {
        $number = ltrim(self::stripPunctuation($key), '+');

        if (! str_starts_with($key, '+') && in_array(strlen($number), [10, 11], true)) {
            $number = '55'.$number;
        }

        return '+'.$number;
    }

    private static function isValidCpf(string $cpf): bool
    {
        if (preg_match('/^\d{11}$/', $cpf) !== 1 || preg_match('/^(\d)\1{10}$/', $cpf) === 1) {
            return false;
        }

        return self::checkDigit(substr($cpf, 0, 9), 10) === $cpf[9]
            && self::checkDigit(substr($cpf, 0, 10), 11) === $cpf[10];
    }

    /**
     * Validate a numeric or alphanumeric CNPJ (alphanumeric issued since July 2026).
     */
    private static function isValidCnpj(string $cnpj): bool
    {
        if (preg_match('/^[0-9A-Z]{12}\d{2}$/', $cnpj) !== 1 || preg_match('/^(\d)\1{13}$/', $cnpj) === 1) {
            return false;
        }

        return self::cnpjCheckDigit(substr($cnpj, 0, 12)) === $cnpj[12]
            && self::cnpjCheckDigit(substr($cnpj, 0, 13)) === $cnpj[13];
    }

    /**
     * Modulo 11 check digit with weights descending from $firstWeight (CPF).
     */
    private static function checkDigit(string $digits, int $firstWeight): string
    {
        $sum = 0;

        foreach (str_split($digits) as $index => $digit) {
            $sum += (int) $digit * ($firstWeight - $index);
        }

        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }

    /**
     * Modulo 11 check digit with weights cycling from 2 to 9, right to left.
     * Each character is worth its ASCII code minus 48, so digits keep their value.
     */
    private static function cnpjCheckDigit(string $characters): string
    {
        $sum = 0;
        $weight = 2;

        foreach (array_reverse(str_split($characters)) as $character) {
            $sum += (ord($character) - 48) * $weight;
            $weight = $weight === 9 ? 2 : $weight + 1;
        }

        $remainder = $sum % 11;

        return (string) ($remainder < 2 ? 0 : 11 - $remainder);
    }
}
