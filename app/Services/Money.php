<?php
namespace App\Services;
use InvalidArgumentException;
final class Money
{
    public static function cents(string|int|float $amount): int
    {
        $value = (string) $amount;
        if (!preg_match('/^\d{1,12}(?:\.\d{1,2})?$/D', $value)) throw new InvalidArgumentException('Enter a non-negative amount with up to two decimal places.');
        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '');
        return (int) $whole * 100 + (int) str_pad($fraction, 2, '0');
    }
    public static function decimal(int $cents): string
    {
        return intdiv($cents, 100).'.'.str_pad((string) ($cents % 100), 2, '0', STR_PAD_LEFT);
    }
}
