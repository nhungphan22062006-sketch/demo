<?php

namespace App\Services;

use App\Models\Store;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class WeatherService
{
    /**
     * Fetch current weather data for a store's coordinates from Open-Meteo API (cached 15 minutes).
     *
     * @return array{temperature: float, wind_speed: float, label: string, icon: string}|null
     */
    public function getStoreWeather(Store $store): ?array
    {
        if ($store->latitude === null || $store->longitude === null) {
            return null;
        }

        $cacheKey = 'tata_store_weather_' . $store->id;

        return Cache::remember($cacheKey, now()->addMinutes(15), function () use ($store): ?array {
            try {
                $response = Http::timeout(3)->get('https://api.open-meteo.com/v1/forecast', [
                    'latitude' => (float) $store->latitude,
                    'longitude' => (float) $store->longitude,
                    'current' => 'temperature_2m,weather_code,wind_speed_10m',
                    'timezone' => 'Asia/Ho_Chi_Minh',
                ]);

                if (!$response->successful()) {
                    return null;
                }

                $current = $response->json('current');
                if (!is_array($current) || !isset($current['temperature_2m'])) {
                    return null;
                }

                [$label, $icon] = $this->mapWeatherCode((int) ($current['weather_code'] ?? 0));

                return [
                    'temperature' => round((float) $current['temperature_2m'], 1),
                    'wind_speed' => round((float) ($current['wind_speed_10m'] ?? 0), 1),
                    'label' => $label,
                    'icon' => $icon,
                ];
            } catch (\Throwable) {
                return null;
            }
        });
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function mapWeatherCode(int $code): array
    {
        return match (true) {
            $code === 0 => ['Trời quang', 'bi-sun-fill text-warning'],
            in_array($code, [1, 2, 3], true) => ['Có mây', 'bi-cloud-sun-fill text-warning'],
            in_array($code, [45, 48], true) => ['Có sương mù', 'bi-cloud-fog2-fill text-secondary'],
            in_array($code, [51, 53, 55, 61, 63, 65, 80, 81, 82], true) => ['Có mưa', 'bi-cloud-rain-fill text-primary'],
            in_array($code, [95, 96, 99], true) => ['Dông bão', 'bi-cloud-lightning-rain-fill text-danger'],
            default => ['Ổn định', 'bi-cloud-fill text-secondary'],
        };
    }
}
