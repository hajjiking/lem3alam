<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;

class ProviderController extends Controller
{
    public function nearby(Request $request)
    {
        $data = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'radius' => ['nullable', 'numeric', 'min:0.1', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:200'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:200'],
        ]);

        $radius = (float) ($data['radius'] ?? 25);
        $perPage = (int) ($data['per_page'] ?? $data['limit'] ?? 50);
        $page = (int) ($data['page'] ?? 1);

        $centerLat = $data['latitude'] ?? $request->user()->latitude;
        $centerLng = $data['longitude'] ?? $request->user()->longitude;

        if ($centerLat === null || $centerLng === null) {
            return response()->json([
                'success' => false,
                'message' => 'Location is required',
                'errors' => [
                    'latitude' => ['Latitude is required'],
                    'longitude' => ['Longitude is required'],
                ],
            ], 422);
        }

        $centerLat = (float) $centerLat;
        $centerLng = (float) $centerLng;
        $latDelta = $radius / 111;
        $lngDelta = $radius / max(cos(deg2rad($centerLat)) * 111, 0.0001);
        $baseQuery = User::query()
            ->where('role', 'tasker')
            ->where('status', 'active')
            ->where('available', true)
            ->whereNotNull('latitude')
            ->whereNotNull('longitude')
            ->whereBetween('latitude', [$centerLat - $latDelta, $centerLat + $latDelta])
            ->whereBetween('longitude', [$centerLng - $lngDelta, $centerLng + $lngDelta]);

        if (config('database.default') === 'sqlite') {
            $providers = $baseQuery
                ->get(['id', 'name', 'latitude', 'longitude'])
                ->map(function (User $user) use ($centerLat, $centerLng) {
                    $distance = $this->calculateDistanceKm(
                        $centerLat,
                        $centerLng,
                        (float) $user->latitude,
                        (float) $user->longitude,
                    );

                    return [
                        'id' => $user->id,
                        'name' => $user->name,
                        'latitude' => (float) $user->latitude,
                        'longitude' => (float) $user->longitude,
                        'distance' => round($distance, 3),
                    ];
                })
                ->filter(fn (array $provider): bool => $provider['distance'] <= $radius)
                ->sortBy('distance')
                ->values();

            $paginator = new LengthAwarePaginator(
                $providers->slice(($page - 1) * $perPage, $perPage)->values(),
                $providers->count(),
                $perPage,
                $page,
            );
        } else {
            $distanceSql = '(6371 * acos(cos(radians(?)) * cos(radians(latitude)) * cos(radians(longitude) - radians(?)) + sin(radians(?)) * sin(radians(latitude))))';

            $paginator = $baseQuery
                ->select(['id', 'name', 'latitude', 'longitude'])
                ->selectRaw("$distanceSql as distance", [$centerLat, $centerLng, $centerLat])
                ->whereRaw("$distanceSql <= ?", [$centerLat, $centerLng, $centerLat, $radius])
                ->orderBy('distance')
                ->paginate($perPage, ['*'], 'page', $page)
                ->through(function (User $u) {
                    return [
                        'id' => $u->id,
                        'name' => $u->name,
                        'latitude' => (float) $u->latitude,
                        'longitude' => (float) $u->longitude,
                        'distance' => round((float) $u->distance, 3),
                    ];
                });
        }

        return response()->json([
            'success' => true,
            'data' => $paginator,
        ]);
    }

    private function calculateDistanceKm(
        float $startLat,
        float $startLng,
        float $endLat,
        float $endLng,
    ): float {
        $earthRadiusKm = 6371;
        $latDelta = deg2rad($endLat - $startLat);
        $lngDelta = deg2rad($endLng - $startLng);

        $a = sin($latDelta / 2) ** 2
            + cos(deg2rad($startLat)) * cos(deg2rad($endLat)) * sin($lngDelta / 2) ** 2;

        return 2 * $earthRadiusKm * atan2(sqrt($a), sqrt(1 - $a));
    }
}
