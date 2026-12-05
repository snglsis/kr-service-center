<?php

namespace App\Support;

use InvalidArgumentException;

/**
 * Грошові обчислення без типів із рухомою комою.
 * Значення подаються рядками з двома знаками; усередині — цілі «копійки».
 */
final class Money
{
    /** "12.50" -> 1250 (кількість і ціна мають не більше двох знаків після коми) */
    public static function toCents(string $value): int
    {
        $value = trim(str_replace(',', '.', $value));
        if (! preg_match('/^\d+(\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException("Некоректне число: {$value}");
        }
        [$int, $frac] = array_pad(explode('.', $value), 2, '0');

        return ((int) $int) * 100 + (int) str_pad($frac, 2, '0');
    }

    public static function fromCents(int $cents): string
    {
        return sprintf('%d.%02d', intdiv($cents, 100), $cents % 100);
    }

    /**
     * Вартість позиції T = округлити(q * p, 2), «половина вгору» (формула 2.1).
     * q і p подано в сотих частках: q*p дає десятитисячні, ділимо на 100 із додаванням 50.
     */
    public static function itemTotal(string $quantity, string $unitPrice): string
    {
        $q = self::toCents($quantity);
        $p = self::toCents($unitPrice);

        return self::fromCents(intdiv($q * $p + 50, 100));
    }

    /** Загальна вартість C = сума округлених позицій (формула 2.2). */
    public static function sum(iterable $totals): string
    {
        $cents = 0;
        foreach ($totals as $t) {
            $cents += self::toCents((string) $t);
        }

        return self::fromCents($cents);
    }
}
