<?php

namespace App\Enums;

enum StockType: string
{
    case In = 'in';
    case Out = 'out';

    public function label(): string
    {
        return match ($this) {
            self::In => 'Stock In',
            self::Out => 'Stock Out',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::In => 'mint',
            self::Out => 'brand',
        };
    }

    public function prefix(): string
    {
        return match ($this) {
            self::In => 'SI',
            self::Out => 'SO',
        };
    }
}
