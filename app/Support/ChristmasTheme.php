<?php

namespace App\Support;

use Carbon\CarbonInterface;

class ChristmasTheme
{
    public static function active(?CarbonInterface $now = null): bool
    {
        if (! config('christmas.enabled')) {
            return false;
        }

        $start = config('christmas.start');
        $end = config('christmas.end');
        if (! $start || ! $end) {
            return false;
        }

        $timezone = config('app.timezone') ?: 'UTC';
        $today = ($now ?? now())->timezone($timezone)->toDateString();

        return $today >= (string) $start && $today <= (string) $end;
    }
}
