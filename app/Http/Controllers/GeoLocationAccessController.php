<?php

namespace App\Http\Controllers;

use App\Http\Requests\CheckCurrentLocationRequest;
use App\Services\GeoLocationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class GeoLocationAccessController extends Controller
{
    public function verify(Request $request): Response
    {
        $message = $request->session()->get('location_message');

        if (! is_string($message)) {
            $message = match ($request->query('reason')) {
                'outside' => 'Anda berada di luar area yang diizinkan. Akses hanya tersedia dalam radius 100 meter.',
                'unconfigured' => 'Titik lokasi utama belum diatur. Hubungi administrator.',
                default => 'Verifikasi lokasi diperlukan untuk melanjutkan.',
            };
        }

        return response()->view('pages.geo-location.verify', [
            'message' => $message,
        ])->header('Cache-Control', 'no-store');
    }

    public function check(
        CheckCurrentLocationRequest $request,
        GeoLocationService $geoLocationService,
    ): JsonResponse {
        $coordinates = $request->validated();
        $latitude = (float) $coordinates['latitude'];
        $longitude = (float) $coordinates['longitude'];

        $request->session()->put('geo_location.position', [
            'latitude' => $latitude,
            'longitude' => $longitude,
            'recorded_at' => now()->timestamp,
        ]);

        $center = $geoLocationService->center();

        if ($center === null) {
            return response()->json([
                'message' => 'Titik lokasi utama belum diatur. Hubungi administrator.',
                'verify_url' => route('location.verify', ['reason' => 'unconfigured'], false),
            ], 503);
        }

        if (! $geoLocationService->isWithinAllowedRadius($center, $latitude, $longitude)) {
            return response()->json([
                'message' => 'Anda berada di luar area yang diizinkan.',
                'verify_url' => route('location.verify', ['reason' => 'outside'], false),
            ], 403);
        }

        $intendedUri = $request->session()->pull('geo_location.intended_uri');
        $redirectUrl = is_string($intendedUri)
            && str_starts_with($intendedUri, '/')
            && ! str_starts_with($intendedUri, '//')
            && ! str_contains($intendedUri, '\\')
                ? $intendedUri
                : route('dashboard', absolute: false);

        return response()->json([
            'message' => 'Lokasi berhasil diverifikasi.',
            'redirect_url' => $redirectUrl,
        ]);
    }
}
