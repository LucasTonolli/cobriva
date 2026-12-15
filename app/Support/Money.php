<?php

namespace App\Support;

/**
 * Formatting of amounts in cents for the contact (R$ 1.234,56), with integers only.
 */
final class Money
{
    /**
     * Format an amount in cents as Brazilian reais, e.g. 123456 → "R$ 1.234,56".
     * Amounts are never negative (RN09).
     */
    public static function format(int $cents): string
    {
        $reais = number_format(intdiv($cents, 100), 0, '', '.');
        $centavos = str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);

        return "R$ {$reais},{$centavos}";
    }
}
