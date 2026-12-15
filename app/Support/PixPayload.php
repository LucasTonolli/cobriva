<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Static Pix payload (BR Code "Copia e Cola"), following the EMV format of the
 * Banco Central: each field is its ID, its length in two digits and its value.
 */
final class PixPayload
{
    private const string GUI = 'br.gov.bcb.pix';

    private const int MAX_KEY_LENGTH = 77;

    private const int MAX_NAME_LENGTH = 25;

    private const int MAX_CITY_LENGTH = 15;

    private const int MAX_AMOUNT_LENGTH = 13;

    private const int MAX_FIELD_LENGTH = 99;

    /**
     * Accented Latin letters and their ASCII form.
     *
     * @var array<string, string>
     */
    private const array TRANSLITERATIONS = [
        'á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'ä' => 'a', 'å' => 'a',
        'Á' => 'A', 'À' => 'A', 'Â' => 'A', 'Ã' => 'A', 'Ä' => 'A', 'Å' => 'A',
        'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e',
        'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'í' => 'i', 'ì' => 'i', 'î' => 'i', 'ï' => 'i',
        'Í' => 'I', 'Ì' => 'I', 'Î' => 'I', 'Ï' => 'I',
        'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'õ' => 'o', 'ö' => 'o', 'ø' => 'o',
        'Ó' => 'O', 'Ò' => 'O', 'Ô' => 'O', 'Õ' => 'O', 'Ö' => 'O', 'Ø' => 'O',
        'ú' => 'u', 'ù' => 'u', 'û' => 'u', 'ü' => 'u',
        'Ú' => 'U', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'ç' => 'c', 'Ç' => 'C', 'ñ' => 'n', 'Ñ' => 'N',
        'ý' => 'y', 'ÿ' => 'y', 'Ý' => 'Y',
    ];

    /**
     * Generate the payload of a static Pix with a fixed amount.
     *
     * The key must already be in the canonical format of its type. Name and city
     * lose their accents and any character outside letters, digits, space, "." and
     * "-", and are cut to the BR Code limits.
     *
     * @throws InvalidArgumentException
     */
    public static function generate(string $key, string $receiverName, string $receiverCity, int $amountCents, string $txid): string
    {
        if ($key === '' || strlen($key) > self::MAX_KEY_LENGTH) {
            throw new InvalidArgumentException('The Pix key must have between 1 and 77 characters.');
        }

        if (preg_match('/^[A-Za-z0-9]{1,25}$/', $txid) !== 1) {
            throw new InvalidArgumentException('The txid must have between 1 and 25 alphanumeric characters.');
        }

        $payload = self::field('00', '01')
            .self::field('26', self::field('00', self::GUI).self::field('01', $key))
            .self::field('52', '0000')
            .self::field('53', '986')
            .self::field('54', self::formatAmount($amountCents))
            .self::field('58', 'BR')
            .self::field('59', self::sanitize($receiverName, self::MAX_NAME_LENGTH, 'receiver name'))
            .self::field('60', self::sanitize($receiverCity, self::MAX_CITY_LENGTH, 'receiver city'))
            .self::field('62', self::field('05', $txid))
            .'6304';

        return $payload.self::crc16($payload);
    }

    /**
     * Calculate the CRC16-CCITT-FALSE (polynomial 0x1021, initial value 0xFFFF)
     * as four uppercase hexadecimal digits.
     */
    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;

        foreach (str_split($data) as $character) {
            $crc ^= ord($character) << 8;

            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0 ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return sprintf('%04X', $crc);
    }

    private static function field(string $id, string $value): string
    {
        $length = strlen($value);

        if ($length > self::MAX_FIELD_LENGTH) {
            throw new InvalidArgumentException("The field {$id} exceeds 99 characters.");
        }

        return $id.sprintf('%02d', $length).$value;
    }

    /**
     * Format an amount in cents as reais with two decimals, without floats.
     */
    private static function formatAmount(int $amountCents): string
    {
        if ($amountCents <= 0) {
            throw new InvalidArgumentException('The amount must be greater than zero.');
        }

        $amount = sprintf('%d.%02d', intdiv($amountCents, 100), $amountCents % 100);

        if (strlen($amount) > self::MAX_AMOUNT_LENGTH) {
            throw new InvalidArgumentException('The amount exceeds 13 characters.');
        }

        return $amount;
    }

    private static function sanitize(string $text, int $maxLength, string $field): string
    {
        $text = strtr($text, self::TRANSLITERATIONS);
        $text = preg_replace('/\s+/u', ' ', $text) ?? '';
        $text = preg_replace('/[^A-Za-z0-9 .\-]/', '', $text) ?? '';
        $text = trim(preg_replace('/ {2,}/', ' ', $text) ?? '');
        $text = rtrim(substr($text, 0, $maxLength));

        if ($text === '') {
            throw new InvalidArgumentException("The {$field} is empty after removing invalid characters.");
        }

        return $text;
    }
}
