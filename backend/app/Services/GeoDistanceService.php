<?php

namespace App\Services;

use App\Models\Agent;

class GeoDistanceService
{
    private const EARTH_RADIUS_METERS = 6371000.0;

    /**
     * Calculate geodesic distance in meters using the Haversine formula.
     */
    public function haversineMeters(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $phi1 = deg2rad($lat1);
        $phi2 = deg2rad($lat2);
        $deltaPhi = deg2rad($lat2 - $lat1);
        $deltaLambda = deg2rad($lng2 - $lng1);

        $a = sin($deltaPhi / 2) ** 2
            + cos($phi1) * cos($phi2) * (sin($deltaLambda / 2) ** 2);

        $c = 2 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));

        return round(self::EARTH_RADIUS_METERS * $c, 2);
    }

    /**
     * Sum sequential GPS breadcrumbs into total route distance in kilometers.
     */
    public function calculatePathDistanceKm(iterable $points): float
    {
        $totalMeters = 0.0;
        $prevLat = null;
        $prevLng = null;

        foreach ($points as $point) {
            $lat = (float) ($point->latitude ?? $point['latitude']);
            $lng = (float) ($point->longitude ?? $point['longitude']);

            if ($prevLat !== null && $prevLng !== null) {
                $totalMeters += $this->haversineMeters($prevLat, $prevLng, $lat, $lng);
            }

            $prevLat = $lat;
            $prevLng = $lng;
        }

        return round($totalMeters / 1000.0, 3);
    }

    /**
     * Find the nearest non-rejected agent within the configured exclusivity radius.
     *
     * @return array{agent: Agent, distance_m: float}|null
     */
    public function findNearestConflict(
        float $latitude,
        float $longitude,
        int $minDistanceMeters,
        ?int $ignoreAgentId = null
    ): ?array {
        $query = Agent::query()->where('approval_status', '!=', 'rejected');
        if ($ignoreAgentId !== null) {
            $query->where('id', '!=', $ignoreAgentId);
        }

        $closest = null;
        $closestDistance = null;

        foreach ($query->get() as $existing) {
            $distance = $this->haversineMeters(
                $latitude,
                $longitude,
                (float) $existing->latitude,
                (float) $existing->longitude
            );

            if ($distance < $minDistanceMeters && ($closestDistance === null || $distance < $closestDistance)) {
                $closest = $existing;
                $closestDistance = $distance;
            }
        }

        if ($closest === null || $closestDistance === null) {
            return null;
        }

        return [
            'agent' => $closest,
            'distance_m' => round($closestDistance, 1),
        ];
    }

    /**
     * Check if a geographic point (lat, lng) lies inside a polygon defined by coordinate vertices.
     * Uses Jordan ray-casting algorithm.
     */
    public function pointInPolygon(float $lat, float $lng, array $polygon): bool
    {
        $numPoints = count($polygon);
        if ($numPoints < 3) {
            return false;
        }

        $inside = false;
        $j = $numPoints - 1;

        for ($i = 0; $i < $numPoints; $i++) {
            $pi = $polygon[$i];
            $pj = $polygon[$j];

            $lat_i = (float) ($pi['lat'] ?? $pi['latitude'] ?? $pi[0] ?? 0);
            $lng_i = (float) ($pi['lng'] ?? $pi['longitude'] ?? $pi[1] ?? 0);
            $lat_j = (float) ($pj['lat'] ?? $pj['latitude'] ?? $pj[0] ?? 0);
            $lng_j = (float) ($pj['lng'] ?? $pj['longitude'] ?? $pj[1] ?? 0);

            if ((($lng_i > $lng) !== ($lng_j > $lng)) &&
                ($lat < ($lat_j - $lat_i) * ($lng - $lng_i) / ($lng_j - $lng_i ?: 0.00000001) + $lat_i)) {
                $inside = ! $inside;
            }
            $j = $i;
        }

        return $inside;
    }

    /**
     * Determine whether a location (lat, lng) is within a distributor's authorized territory.
     * Evaluates custom coverage_polygon first, then fallback to center hub pin and radius_km.
     *
     * @return array{is_inside: bool, type: string, distance_km: ?float, allowed_radius_km: ?float}
     */
    public function isWithinDistributorTerritory(float $latitude, float $longitude, \App\Models\User $user): array
    {
        // 1. Evaluate custom coverage_polygon
        $polygon = $user->coverage_polygon;
        if (is_string($polygon)) {
            $decoded = json_decode($polygon, true);
            if (is_array($decoded)) {
                $polygon = $decoded;
            }
        }

        if (!empty($polygon) && is_array($polygon) && count($polygon) >= 3) {
            $isInside = $this->pointInPolygon($latitude, $longitude, $polygon);
            return [
                'is_inside' => $isInside,
                'type' => 'polygon',
                'distance_km' => null,
                'allowed_radius_km' => null,
            ];
        }

        // 2. Fallback to center hub point & radius_km
        if ($user->latitude !== null && $user->longitude !== null) {
            $meters = $this->haversineMeters($latitude, $longitude, (float) $user->latitude, (float) $user->longitude);
            $distKm = round($meters / 1000.0, 2);
            $allowedRadiusKm = (float) ($user->radius_km ?: 50.0);

            return [
                'is_inside' => ($distKm <= $allowedRadiusKm),
                'type' => 'circle',
                'distance_km' => $distKm,
                'allowed_radius_km' => $allowedRadiusKm,
            ];
        }

        // 3. Fallback if no location configured on distributor yet
        return [
            'is_inside' => true,
            'type' => 'unassigned',
            'distance_km' => 0.0,
            'allowed_radius_km' => 50.0,
        ];
    }

    /**
     * Reverse-geocode latitude/longitude into structured address details (city, district, state, pincode, formatted_address).
     * Caches response for 1 hour to prevent redundant external API calls.
     *
     * @return array{formatted_address: string, city: string, district: string, state: string, pincode: string}
     */
    public function reverseGeocodeDetails(float $latitude, float $longitude): array
    {
        $cacheKey = 'revgeo_det_' . round($latitude, 4) . '_' . round($longitude, 4);

        return \Illuminate\Support\Facades\Cache::remember($cacheKey, 3600, function () use ($latitude, $longitude) {
            $result = [
                'formatted_address' => '',
                'city' => '',
                'district' => '',
                'state' => '',
                'pincode' => '',
            ];

            // 1. Try Google Geocoding if API key is present
            $googleKey = \App\Models\AppSetting::get('google_maps_api_key')
                ?: (config('services.google.maps_api_key') ?: env('GOOGLE_MAPS_API_KEY'));

            if ($googleKey) {
                try {
                    $res = \Illuminate\Support\Facades\Http::timeout(3)
                        ->get('https://maps.googleapis.com/maps/api/geocode/json', [
                            'latlng' => "{$latitude},{$longitude}",
                            'key' => $googleKey,
                        ]);
                    if ($res->successful()) {
                        $json = $res->json();
                        if (!empty($json['results'][0])) {
                            $top = $json['results'][0];
                            $result['formatted_address'] = (string) ($top['formatted_address'] ?? '');
                            foreach ($top['address_components'] ?? [] as $comp) {
                                $types = $comp['types'] ?? [];
                                if (in_array('postal_code', $types)) {
                                    $result['pincode'] = (string) $comp['long_name'];
                                } elseif (in_array('administrative_area_level_1', $types)) {
                                    $result['state'] = (string) $comp['long_name'];
                                } elseif (in_array('administrative_area_level_2', $types)) {
                                    $result['district'] = (string) $comp['long_name'];
                                } elseif (in_array('locality', $types) || in_array('sublocality_level_1', $types) || in_array('administrative_area_level_3', $types)) {
                                    if (empty($result['city'])) {
                                        $result['city'] = (string) $comp['long_name'];
                                    }
                                }
                            }
                            if (!empty($result['formatted_address'])) {
                                return $result;
                            }
                        }
                    }
                } catch (\Throwable $e) {}
            }

            // 2. Fallback to OpenStreetMap Nominatim reverse geocode
            try {
                $res = \Illuminate\Support\Facades\Http::timeout(4)
                    ->withHeaders(['User-Agent' => 'RedyonApp/1.0'])
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'lat' => $latitude,
                        'lon' => $longitude,
                        'format' => 'json',
                    ]);
                if ($res->successful()) {
                    $json = $res->json();
                    $addr = $json['address'] ?? [];
                    $result['formatted_address'] = (string) ($json['display_name'] ?? '');
                    $result['pincode'] = (string) ($addr['postcode'] ?? '');
                    $result['state'] = (string) ($addr['state'] ?? '');
                    $result['district'] = (string) ($addr['state_district'] ?? $addr['county'] ?? $addr['district'] ?? '');
                    $result['city'] = (string) ($addr['city'] ?? $addr['town'] ?? $addr['village'] ?? $addr['municipality'] ?? $addr['suburb'] ?? '');
                    return $result;
                }
            } catch (\Throwable $e) {}

            return $result;
        });
    }

    /**
     * Reverse-geocode latitude/longitude into a human-readable place name/address.
     * Caches response for 1 hour to prevent redundant external API calls.
     */
    public function reverseGeocodeName(float $latitude, float $longitude): string
    {
        $details = $this->reverseGeocodeDetails($latitude, $longitude);
        if (!empty($details['formatted_address'])) {
            $parts = array_filter([
                $details['city'],
                $details['district'],
                $details['state'],
            ]);
            if (!empty($parts)) {
                return implode(', ', array_unique($parts));
            }
            $segs = array_slice(array_map('trim', explode(',', $details['formatted_address'])), 0, 3);
            return implode(', ', $segs);
        }

        return sprintf('Location (%0.4f, %0.4f)', $latitude, $longitude);
    }
}
