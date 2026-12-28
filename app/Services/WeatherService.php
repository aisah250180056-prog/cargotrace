<?php

namespace App\Services;

use Exception;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WeatherService
{
    /**
     * Mengambil data cuaca maritim dari Open-Meteo API (Slide 09)
     * Menggunakan Laravel HTTP Client, Timeout 4s, dan Cache 30 menit
     */
    public function getWeather(float $latitude, float $longitude): ?array
    {
        // Cache key unik berdasarkan koordinat
        $cacheKey = "weather_{$latitude}_{$longitude}";

        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        try {
            // Request ke API cuaca dengan timeout cepat agar halaman tetap responsif saat offline
            $response = Http::connectTimeout(1)->timeout(2)->get('https://api.open-meteo.com/v1/forecast', [
                'latitude'      => $latitude,
                'longitude'     => $longitude,
                'current'       => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                'timezone'      => 'UTC',
            ]);

            if ($response->successful()) {
                $current = $response->json('current');
                $weatherCode = (int) ($current['weather_code'] ?? 0);

                $data = [
                    'temperature'       => $current['temperature_2m'] ?? 25.0,
                    'relative_humidity' => $current['relative_humidity_2m'] ?? 75,
                    'wind_speed'        => $current['wind_speed_10m'] ?? 12.0,
                    'condition'         => $this->mapWeatherCode($weatherCode),
                    'weather_code'      => $weatherCode,
                    'synced_at'         => now()->toDateTimeString(),
                ];

                Cache::put($cacheKey, $data, 1800);
                return $data;
            }

            Log::warning("Open-Meteo API returned non-200: " . $response->status());
        } catch (Exception $e) {
            // Graceful fallback jika terjadi network error / offline (Slide 09)
            Log::warning("External Weather API failure: " . $e->getMessage());
        }

        $fallback = [
            'temperature'       => 24.5,
            'relative_humidity' => 78,
            'wind_speed'        => 14.2,
            'condition'         => 'Sebagian Berawan (Fallback)',
            'weather_code'      => 2,
            'synced_at'         => now()->toDateTimeString(),
        ];

        Cache::put($cacheKey, $fallback, 120);
        return $fallback;
    }

    /**
     * Menerjemahkan WMO Weather Codes menjadi teks kondisi cuaca maritim
     */
    protected function mapWeatherCode(int $code): string
    {
        return match (true) {
            $code === 0       => 'Cerah (Clear Sky)',
            $code <= 3        => 'Sebagian Berawan (Partly Cloudy)',
            $code <= 48       => 'Berkabut (Foggy / Haze)',
            $code <= 67       => 'Hujan Ringan / Sedang (Rain)',
            $code <= 77       => 'Bersalju (Snow)',
            $code >= 95       => 'Badai Petir Maritim (Thunderstorm)',
            default           => 'Berawan (Cloudy)',
        };
    }
}