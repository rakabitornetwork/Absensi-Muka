<?php

namespace App\Services;

class Geo
{
    /**
     * Great-circle (Haversine) distance in whole meters.
     */
    public static function distanceInMeters(float $latA, float $lngA, float $latB, float $lngB): int
    {
        $latDelta = deg2rad($latB - $latA);
        $lngDelta = deg2rad($lngB - $lngA);

        $a = sin($latDelta / 2) ** 2 + cos(deg2rad($latA)) * cos(deg2rad($latB)) * sin($lngDelta / 2) ** 2;

        return (int) round(6371000 * 2 * asin(min(1, sqrt($a))));
    }
}
