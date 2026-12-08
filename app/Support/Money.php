<?php

namespace App\Support;

class Money
{
    /** Format nominal rupiah tanpa desimal, mis. 15000 → "Rp15.000". */
    public static function rupiah(int|float|null $amount): string
    {
        return 'Rp'.number_format((int) ($amount ?? 0), 0, ',', '.');
    }
}
