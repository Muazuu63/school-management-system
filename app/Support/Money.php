<?php

namespace App\Support;

class Money
{
    public static function format(string|int|float|null $amount): string
    {
        $value = bcadd((string) ($amount ?? 0), '0', 2);

        return '৳'.number_format((float) $value, 2);
    }
}
