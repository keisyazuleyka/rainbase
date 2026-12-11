<?php

namespace App\Services;

use App\Models\Setting;
use Carbon\CarbonInterface;

class PenaltyCalculator
{
    /** Late Penalty = CEILING(late minutes / 60) x rate. Partial hours round up. */
    public static function forMinutes(int $lateMinutes, ?int $rate = null): int
    {
        $rate ??= (int) Setting::get('late_fee_per_hour', 10000);
        return $lateMinutes <= 0 ? 0 : (int) ceil($lateMinutes / 60) * $rate;
    }

    public static function lateMinutes(CarbonInterface $scheduled, CarbonInterface $actual): int
    {
        $seconds = $actual->getTimestamp() - $scheduled->getTimestamp();
        return $seconds <= 0 ? 0 : (int) ceil($seconds / 60);
    }

    public static function between(CarbonInterface $scheduled, CarbonInterface $actual, ?int $rate = null): int
    {
        return self::forMinutes(self::lateMinutes($scheduled, $actual), $rate);
    }
}
