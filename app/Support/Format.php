<?php

namespace App\Support;

class Format
{
    public static function rupiah(int|float|null $n): string
    {
        return 'Rp '.number_format((float) $n, 0, ',', '.');
    }
}
