<?php

use App\Helpers\FormatHelper;

if (! function_exists('fa_date')) {
    function fa_date(mixed $date): string
    {
        return FormatHelper::faDateNum($date instanceof \DateTimeInterface || is_string($date) || $date === null ? $date : (string) $date);
    }
}

if (! function_exists('fa_datetime')) {
    function fa_datetime(mixed $date): string
    {
        return FormatHelper::faDateTimeNum($date instanceof \DateTimeInterface || is_string($date) || $date === null ? $date : (string) $date);
    }
}
