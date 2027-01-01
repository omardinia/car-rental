<?php

declare(strict_types=1);

class DateHelper
{
    public static function formatDate(string $date): string
    {
        return date('M d, Y', strtotime($date));
    }
}
