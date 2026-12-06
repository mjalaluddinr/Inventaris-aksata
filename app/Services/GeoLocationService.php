<?php

namespace App\Services;

use App\Models\GeoLocation;

class GeoLocationService
{
    public const ALLOWED_RADIUS_METERS = 100;

    private const EARTH_RADIUS_METERS = 6_371_000;

    public function center(): ?GeoLocation
    {
        return GeoLocation::query()->find(GeoLocation::SINGLETON_ID);
    }

    public function isWithinAllowedRadius(GeoLocation $center, float $latitude, float $longitude): bool
    {
        $latitudeDifference = deg2rad($latitude - (float) $center->latitude);
        $longitudeDifference = deg2rad($longitude - (float) $center->longitude);
        $centerLatitude = deg2rad((float) $center->latitude);
        $userLatitude = deg2rad($latitude);

        $haversine = (sin($latitudeDifference / 2) ** 2)
            + (cos($centerLatitude) * cos($userLatitude) * (sin($longitudeDifference / 2) ** 2));
        $distance = 2 * self::EARTH_RADIUS_METERS * asin(min(1, sqrt($haversine)));

        return $distance <= self::ALLOWED_RADIUS_METERS;
    }
}
