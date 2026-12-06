<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveGeoLocationRequest;
use App\Models\GeoLocation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class GeoLocationController extends Controller
{
    public function index(): Response
    {
        return response()->view('pages.admin.geo-location', [
            'location' => GeoLocation::query()->find(GeoLocation::SINGLETON_ID),
        ])->header('Cache-Control', 'no-store'); // ASVS V14.3.2: Do not cache the saved area coordinates in browsers.
    }

    public function store(SaveGeoLocationRequest $request): RedirectResponse
    {
        $coordinates = $request->validated();

        // ASVS V2.3.3: Keep singleton cleanup and center replacement in one transaction.
        DB::transaction(function () use ($coordinates): void {
            GeoLocation::query()
                ->where('id', '!=', GeoLocation::SINGLETON_ID)
                ->delete();

            $location = GeoLocation::query()->find(GeoLocation::SINGLETON_ID) ?? new GeoLocation;
            $location->id = GeoLocation::SINGLETON_ID;
            $location->fill($coordinates);
            $location->save();
        });

        $request->session()->put('geo_location.position', [
            'latitude' => (float) $coordinates['latitude'],
            'longitude' => (float) $coordinates['longitude'],
            'recorded_at' => now()->timestamp,
        ]);

        return to_route('admin.geo-location.index')
            ->with('success', 'Titik lokasi utama berhasil disimpan.');
    }
}
