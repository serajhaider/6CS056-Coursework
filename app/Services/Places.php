<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;

class Places
{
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
        if (blank($key)) {
            return null;
        }

        return Cache::remember('geo.np.en.'.sha1(mb_strtolower($text)), 3600, function () use ($key, $text) {
            $response = $this->get('https://api.geoapify.com/v1/geocode/search', ['text' => $text, 'filter' => 'countrycode:np', 'format' => 'json', 'limit' => 5, 'lang' => 'en', 'apiKey' => $key]);
            if (! is_array($response['results'] ?? null) || ! array_is_list($response['results'])) {
                return null;
            }
            $items = [];
            foreach (array_slice($response['results'], 0, 5) as $row) {
                if (! is_array($row) || Validator::make($row, [
                    'formatted' => 'required|string|max:255',
                    'lat' => 'required|numeric|between:-90,90',
                    'lon' => 'required|numeric|between:-180,180',
                    'country_code' => 'required|string|in:np',
                ])->fails()) {
                    continue;
                }
                $item = ['formatted' => $row['formatted'], 'lat' => (float) $row['lat'], 'lon' => (float) $row['lon']];
                foreach (['name', 'city', 'district', 'state', 'country', 'place_id'] as $field) {
                    $value = $row[$field] ?? null;
                    if (is_string($value) && filled($value) && mb_strlen($value) <= ($field === 'place_id' ? 255 : 150)) {
                        $item[$field] = $value;
                    }
                }
                if (! str_contains(implode(' ', $item), $key)) {
                    $items[] = $item;
                }
            }

            return $items;
        });
    }
}
