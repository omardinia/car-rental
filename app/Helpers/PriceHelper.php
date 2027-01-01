<?php

declare(strict_types=1);

class PriceHelper
{
    public static function calculateTotal(float $price, int $days): float
    {
        return $price * $days;
    }
}
