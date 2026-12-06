<?php

namespace App\Http\Middleware;

use App\Services\GeoLocationService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserWithinGeoFence
{
    // ASVS V8.2.4: Require fresh location context during existing authenticated sessions.
    private const LOCATION_MAX_AGE_SECONDS = 60;

    public function __construct(private GeoLocationService $geoLocationService) {}

    /**
     * ASVS V8.3.1: Enforce location authorization on the trusted server, alongside route authentication and permissions.
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user() || $request->routeIs('admin.geo-location.*', 'location.verify', 'location.check')) {
            return $next($request);
        }

        $center = $this->geoLocationService->center();

        if ($center === null) {
            return $this->deny($request, 'unconfigured', 'Titik lokasi utama belum diatur. Hubungi administrator.', 503);
        }

        $position = $this->freshPosition($request->session()->get('geo_location.position'));

        if ($position === null) {
            return $this->deny($request, 'verify', 'Verifikasi lokasi diperlukan untuk melanjutkan.', 428);
        }

        if (! $this->geoLocationService->isWithinAllowedRadius($center, $position['latitude'], $position['longitude'])) {
            return $this->deny($request, 'outside', 'Anda berada di luar area yang diizinkan.', 403);
        }

        return $next($request);
    }

    /**
     * @return array{latitude: float, longitude: float}|null
     */
    private function freshPosition(mixed $position): ?array
    {
        if (! is_array($position)) {
            return null;
        }

        $latitude = $position['latitude'] ?? null;
        $longitude = $position['longitude'] ?? null;
        $recordedAt = filter_var($position['recorded_at'] ?? null, FILTER_VALIDATE_INT);
        $now = now()->timestamp;

        if (
            ! is_numeric($latitude)
            || ! is_numeric($longitude)
            || (float) $latitude < -90
            || (float) $latitude > 90
            || (float) $longitude < -180
            || (float) $longitude > 180
            || $recordedAt === false
            || $recordedAt > $now
            || $now - $recordedAt > self::LOCATION_MAX_AGE_SECONDS
        ) {
            return null;
        }

        return [
            'latitude' => (float) $latitude,
            'longitude' => (float) $longitude,
        ];
    }

    private function deny(Request $request, string $reason, string $message, int $status): Response
    {
        $requestUri = $request->getRequestUri();

        if (
            str_starts_with($requestUri, '/')
            && ! str_starts_with($requestUri, '//')
            && ! str_contains($requestUri, '\\')
        ) {
            $request->session()->put('geo_location.intended_uri', $requestUri);
        }

        $verifyUrl = route('location.verify', ['reason' => $reason], false);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'message' => $message,
                'verify_url' => $verifyUrl,
            ], $status);
        }

        return redirect()->to($verifyUrl)->with('location_message', $message);
    }
}
