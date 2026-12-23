<?php

declare(strict_types=1);

namespace App\Support;

final class Money
{
    public static function format(int $cents): string
    {
        return ($cents % 100 === 0 ? (string) intdiv($cents, 100) : number_format($cents / 100, 2, ',', '.')) . "\u{00A0}€";
    }
}
