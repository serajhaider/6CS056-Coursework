<?php

namespace Tests\Feature;

use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PlaceTest extends TestCase
{
    public function test_only_owner_can_geocode_and_key_never_reaches_the_browser(): void
    {
        config(['services.geoapify.key' => 'test-only']);
        Http::fake(['api.geoapify.com/v1/geocode/search*' => Http::response(['results' => [['formatted' => 'Patan', 'lat' => 27.6, 'lon' => 85.3, 'other' => 'ignored']]])]);
        $this->actingAs(User::factory()->create())->getJson('/studio/geocode?q=Patan')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'photographer_admin']))->getJson('/studio/geocode?q=Patan')->assertOk()->assertJsonPath('items.0.formatted', 'Patan')->assertDontSee('test-only');
        Http::assertSent(fn ($r) => $r['filter'] === 'countrycode:np' && $r['format'] === 'json');
    }

    public function test_forecast_uses_nepal_day_and_caches_across_dates(): void
    {
        $p = Package::factory()->create();
        $path = '/places/'.$p->location_id;
        $this->get('/places')->assertOk();
        $this->get($path)->assertOk()->assertSee('Ason');
        Http::fake(['api.open-meteo.com/v1/forecast*' => Http::response([
            'current' => ['time' => '2027-01-01T09:00', 'temperature_2m' => 12, 'relative_humidity_2m' => 23, 'wind_speed_10m' => 4, 'cloud_cover' => 5, 'weather_code' => 1],
            'daily' => ['time' => ['2027-01-01', '2027-01-02'], 'sunrise' => ['2027-01-01T06:01', '2027-01-02T06:02'], 'sunset' => ['2027-01-01T17:31', '2027-01-02T17:32'], 'temperature_2m_min' => [1, 3], 'temperature_2m_max' => [18, 19], 'precipitation_probability_max' => [0, 10]]])]);
        $this->getJson("$path/forecast?date=2027-01-02")->assertOk()->assertJsonPath('forecast.sunrise', '06:02');
        $this->getJson("$path/forecast?date=2027-02-01")->assertJsonPath('forecast', null)->assertJsonPath('cached', true);
        Http::assertSentCount(1);
    }

    public function test_provider_failure_does_not_hide_the_meeting_point(): void
    {
        $p = Package::factory()->create();
        Http::fake(['api.open-meteo.com/v1/forecast*' => Http::response([], 429)]);
        $this->getJson("/places/$p->location_id/forecast")->assertServiceUnavailable();
        $this->get("/places/$p->location_id")->assertOk()->assertSee('Check availability');
    }
}
