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
     * @return array{latitude: float, longitude: float, location_label: string}|null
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
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    public static function syncDeviceLocation(Device $device): void
    {
        if ($device->latitude !== null && $device->longitude !== null) {
            return;
        }

        $geo = self::lookupIp($device->public_ip);
        if ($geo !== null) {
            $device->update($geo);
        }
    }
}
