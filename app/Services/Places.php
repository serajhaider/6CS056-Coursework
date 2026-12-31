<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class Places
{
    private const NOW = 'temperature_2m,relative_humidity_2m,weather_code,cloud_cover,wind_speed_10m';

    private const DAILY = 'sunrise,sunset,temperature_2m_max,temperature_2m_min,precipitation_probability_max';

    private function get(string $url, array $params): ?array
    {
        try {
            $r = Http::acceptJson()->connectTimeout(2)->timeout(4)->withoutRedirecting()
                ->retry(2, 180, fn (\Throwable $e) => $e instanceof ConnectionException || ($e instanceof RequestException && $e->response->serverError()), throw: false)->get($url, $params);

            return $r->successful() && is_array($r->json()) ? $r->json() : null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function search(string $text): ?array
    {
        $key = config('services.geoapify.key');
        if (! $key) {
            return null;
        }

        return Cache::remember('geo.np.'.sha1(strtolower($text)), 3600, function () use ($key, $text) {
            $response = $this->get('https://api.geoapify.com/v1/geocode/search', ['text' => $text, 'filter' => 'countrycode:np', 'format' => 'json', 'limit' => 5, 'apiKey' => $key]);
            if (! is_array($response['results'] ?? null)) {
                return null;
            }
            $items = [];
            foreach ($response['results'] as $row) {
                if (! is_array($row) || Validator::make($row, ['formatted' => 'required|string', 'lat' => 'required|numeric|between:-90,90', 'lon' => 'required|numeric|between:-180,180', 'country_code' => 'sometimes|in:np', 'place_id' => 'nullable|string', 'city' => 'nullable|string', 'name' => 'nullable|string'])->fails()) {
                    continue;
                }
                $items[] = array_intersect_key($row, array_flip(['formatted', 'city', 'lat', 'lon', 'name', 'place_id']));
            }

            return $items;
        });
    }

    public function weather(Location $place, string $date): ?array
    {
        $key = "weather.$place->latitude.$place->longitude";
        $cached = Cache::get($key);
        $data = $cached ?? $this->get('https://api.open-meteo.com/v1/forecast', ['latitude' => $place->latitude, 'longitude' => $place->longitude, 'timezone' => Calendar::ZONE, 'current' => self::NOW, 'daily' => self::DAILY]);
        if (! is_array($data['current'] ?? null) || ! is_array($data['daily']['time'] ?? null) || ! $data['daily']['time']) {
            return null;
        }
        $now = $data['current'];
        $fields = explode(',', self::NOW);
        if (Validator::make($now, ['time' => 'required|date_format:Y-m-d\TH:i'] + array_fill_keys($fields, 'required|numeric'))->fails()) {
            return null;
        }
        $days = $data['daily'];
        $forecast = null;
        foreach ($days['time'] as $i => $day) {
            if (! is_string($day) || ! preg_match('/^\d{4}-\d\d-\d\d$/', $day)) {
                return null;
            }
            $values = [];
            foreach (explode(',', self::DAILY) as $field) {
                if (! is_array($days[$field] ?? null)) {
                    return null;
                }
                $value = $days[$field][$i] ?? null;
                if (in_array($field, ['sunrise', 'sunset'])) {
                    if (! is_string($value) || ! preg_match('/^\d{4}-\d\d-\d\dT\d\d:\d\d$/', $value)) {
                        return null;
                    }
                    $value = substr($value, -5);
                } elseif (! is_numeric($value)) {
                    return null;
                }
                $values[$field] = $value;
            }
            if ($day === $date) {
                $forecast = $values;
            }
        }
        if (! $cached) {
            Cache::put($key, $data, 900);
        }

        return ['current' => array_intersect_key($now, array_flip([...$fields, 'time'])), 'forecast' => $forecast, 'date' => $date, 'through' => end($days['time']), 'cached' => (bool) $cached];
    }
}
