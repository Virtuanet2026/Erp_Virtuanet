<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class DeliveryGeocodingController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address' => ['required', 'string', 'max:500'],
        ]);

        $address = Str::squish($validated['address']);
        $query = Str::contains(Str::lower($address), 'osorno')
            ? "{$address}, Región de Los Lagos, Chile"
            : "{$address}, Osorno, Región de Los Lagos, Chile";
        $cacheKey = 'delivery-geocode:'.sha1(Str::lower($query));

        if ($cached = Cache::get($cacheKey)) {
            return response()->json($cached);
        }

        if (RateLimiter::tooManyAttempts('nominatim-geocoding', 1)) {
            return response()->json([
                'message' => 'Espere un segundo antes de buscar otra dirección.',
            ], 429);
        }

        RateLimiter::hit('nominatim-geocoding', 1);

        $response = Http::acceptJson()
            ->withUserAgent(config('services.nominatim.user_agent'))
            ->timeout(8)
            ->get(config('services.nominatim.url').'/search', [
                'q' => $query,
                'format' => 'jsonv2',
                'limit' => 1,
                'countrycodes' => 'cl',
                'viewbox' => '-73.30,-40.45,-72.95,-40.75',
                'bounded' => 1,
                'addressdetails' => 1,
            ]);

        if ($response->failed()) {
            return response()->json([
                'message' => 'El servicio de mapas no está disponible. Marque la ubicación manualmente.',
            ], 503);
        }

        $place = $response->json()[0] ?? null;

        if (! $place) {
            return response()->json([
                'message' => 'No encontramos esa dirección dentro de Osorno. Revísela o marque el punto en el mapa.',
            ], 404);
        }

        $result = [
            'latitude' => round((float) $place['lat'], 7),
            'longitude' => round((float) $place['lon'], 7),
            'display_name' => $place['display_name'] ?? $query,
        ];

        Cache::put($cacheKey, $result, now()->addDays(30));

        return response()->json($result);
    }
}
