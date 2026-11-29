<?php

namespace App\Services;

use App\Models\Device;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class GeoLocationService
{
    /**
     * Resolve approximate latitude/longitude/city from a public IP address (cached 24h).
     *
     * @return array{latitude: float, longitude: float, location_label: string, location_source: string}|null
     */
    public static function lookupIp(?string $ip): ?array
    {
        $ip = trim((string) $ip);
        if ($ip === '' || ! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return null;
        }

        return Cache::remember("geo_ip_{$ip}", now()->addHours(24), function () use ($ip) {
            try {
                $response = Http::timeout(3)->get("http://ip-api.com/json/{$ip}", [
                    'fields' => 'status,lat,lon,city,regionName,country',
                ]);

                if (! $response->ok()) {
                    return null;
                }

                $json = $response->json();
                if (($json['status'] ?? '') !== 'success' || ! isset($json['lat'], $json['lon'])) {
                    return null;
                }

                $parts = array_filter([
                    $json['city'] ?? null,
                    $json['regionName'] ?? null,
                    $json['country'] ?? null,
                ]);

                return [
                    'latitude' => (float) $json['lat'],
                    'longitude' => (float) $json['lon'],
                    'location_label' => implode(', ', $parts) ?: 'Unknown Location',
                    'location_source' => 'ip',
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Reverse-geocode coordinates into a readable address using OpenStreetMap Nominatim (cached 24h).
     */
    public static function reverseGeocode(float $lat, float $lng): ?string
    {
        $key = sprintf('geo_rev_%.5f_%.5f', $lat, $lng);

        return Cache::remember($key, now()->addHours(24), function () use ($lat, $lng) {
            try {
                $response = Http::timeout(4)
                    ->withHeaders([
                        'User-Agent' => 'SIMON-PC/1.1 (monitoring@simonpc.local)',
                        'Accept-Language' => 'id,en',
                    ])
                    ->get('https://nominatim.openstreetmap.org/reverse', [
                        'format' => 'jsonv2',
                        'lat' => $lat,
                        'lon' => $lng,
                        'zoom' => 17,
                        'addressdetails' => 1,
                    ]);

                if (! $response->ok()) {
                    return null;
                }

                $json = $response->json();
                $addr = $json['address'] ?? [];
                $parts = array_values(array_filter([
                    $addr['road'] ?? $addr['building'] ?? $addr['amenity'] ?? null,
                    $addr['suburb'] ?? $addr['village'] ?? $addr['neighbourhood'] ?? null,
                    $addr['city'] ?? $addr['town'] ?? $addr['county'] ?? $addr['state_district'] ?? null,
                    $addr['state'] ?? null,
                ]));

                if (! empty($parts)) {
                    return mb_substr(implode(', ', array_unique($parts)), 0, 190);
                }

                if (! empty($json['display_name'])) {
                    return mb_substr((string) $json['display_name'], 0, 190);
                }

                return null;
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * Save GPS/Windows Location coordinates reported by the agent unless manually pinned by admin.
     */
    public static function applyAgentCoordinates(Device $device, float $lat, float $lng, ?string $label = null): void
    {
        if ($device->location_source === 'manual') {
            return;
        }

        if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
            return;
        }

        // Skip redundant reverse geocode if coordinates barely moved (~15m) and already GPS
        $sameSpot = $device->location_source === 'gps'
            && $device->latitude !== null
            && $device->longitude !== null
            && abs((float) $device->latitude - $lat) < 0.00015
            && abs((float) $device->longitude - $lng) < 0.00015;

        if ($sameSpot && ! empty($device->location_label)) {
            return;
        }

        $resolvedLabel = trim((string) $label);
        if ($resolvedLabel === '') {
            $resolvedLabel = self::reverseGeocode($lat, $lng)
                ?? sprintf('%.5f, %.5f', $lat, $lng);
        }

        $device->update([
            'latitude' => round($lat, 7),
            'longitude' => round($lng, 7),
            'location_label' => $resolvedLabel,
            'location_source' => 'gps',
        ]);
    }

    public static function syncDeviceLocation(Device $device, bool $forceRefreshIp = false): void
    {
        if ($device->location_source === 'manual' || $device->location_source === 'gps') {
            return;
        }

        if (! $forceRefreshIp && $device->latitude !== null && $device->longitude !== null) {
            return;
        }

        $geo = self::lookupIp($device->public_ip);
        if ($geo !== null) {
            $device->update($geo);
        }
    }
}
