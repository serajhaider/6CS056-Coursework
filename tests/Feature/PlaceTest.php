<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\Location;
use App\Models\Package;
use App\Models\User;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PlaceTest extends TestCase
{
    private const SEARCH = '/studio/geocode?q=';

    private const ENDPOINT = 'api.geoapify.com/v1/geocode/search*';

    private const LOCATION = [
        'name' => 'Temple gate', 'address' => 'Durbar Square', 'city' => 'Patan',
        'latitude' => 27.6731234, 'longitude' => 85.3253456, 'instructions' => 'By the museum entrance',
    ];

    private function signInPhotographer(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'photographer_admin']));
    }

    public function test_only_verified_photographer_can_use_valid_search_queries(): void
    {
        Http::fake();
        $path = self::SEARCH.'Patan';
        $this->getJson($path)->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson($path)->assertForbidden();
        $owner = User::factory()->unverified()->create(['role' => 'photographer_admin']);
        $this->actingAs($owner)->getJson($path)->assertForbidden();
        $owner->markEmailAsVerified();
        foreach (['', 'ab', str_repeat('a', 121)] as $bad) {
            $this->getJson(self::SEARCH.$bad)->assertJsonValidationErrors('q');
        }
        config(['services.geoapify.key' => '']);
        $this->getJson($path)->assertServiceUnavailable()->assertSee('manually');
        Http::assertNothingSent();
    }

    public function test_nepal_search_limits_validates_and_caches_only_public_fields(): void
    {
        $this->signInPhotographer();
        $key = Str::random();
        config(['services.geoapify.key' => $key]);
        $item = ['formatted' => 'Patan Durbar Square, Lalitpur', 'lat' => 27.673, 'lon' => 85.325,
            'district' => 'Lalitpur', 'state' => 'Bagmati', 'country' => 'Nepal', 'place_id' => 'id'];
        $record = $item + ['country_code' => 'np', 'raw' => $key, 'city' => []];
        Http::fake([self::ENDPOINT => Http::response(['results' => [
            $record, ['lat' => 91] + $record, ['lon' => -181] + $record, ['country_code' => 'in'] + $record, null, $record,
        ]])]);
        $this->getJson(self::SEARCH.'Patan')->assertOk()->assertExactJson(['items' => [$item]]);
        $this->getJson(self::SEARCH.'patan')->assertOk()->assertJsonCount(1, 'items');
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->method() === 'GET' &&
            $request['filter'] === 'countrycode:np' && $request['format'] === 'json' &&
            $request['lang'] === 'en' && (int) $request['limit'] === 5 &&
            $request['text'] === 'Patan' && $request['apiKey'] === $key);
        $this->travel(61)->minutes();
        $this->getJson(self::SEARCH.'Patan')->assertOk();
        Http::assertSentCount(2);
    }

    public static function providerErrors(): array
    {
        return [[400], [401], [403], [429], [500], [503]];
    }

    #[DataProvider('providerErrors')]
    public function test_provider_errors_are_private_and_allow_manual_entry(int $status): void
    {
        $this->signInPhotographer();
        $key = Str::random();
        config(['services.geoapify.key' => $key]);
        Http::fake([self::ENDPOINT => Http::response(['error' => $key], $status)]);
        $this->getJson(self::SEARCH.'Nagarkot')->assertServiceUnavailable()
            ->assertExactJson(['message' => 'Lookup unavailable. Enter coordinates manually.']);
        Http::assertSentCount($status >= 500 ? 2 : 1);
    }

    public function test_timeout_malformed_response_and_no_matches_are_distinct(): void
    {
        $this->signInPhotographer();
        config(['services.geoapify.key' => Str::random()]);
        Http::fake([self::ENDPOINT => Http::sequence()
            ->pushFailedConnection()->pushFailedConnection()
            ->push('bad json')->push(['results' => 'bad'])->push(['results' => []])]);
        $path = self::SEARCH.'Sarangkot';
        $this->getJson($path)->assertServiceUnavailable();
        $this->getJson($path)->assertServiceUnavailable();
        $this->getJson($path)->assertServiceUnavailable();
        $this->getJson($path)->assertOk()->assertExactJson(['items' => []]);
    }

    public function test_landmark_queries_are_forwarded_and_studio_limit_is_enforced(): void
    {
        $this->signInPhotographer();
        config(['services.geoapify.key' => Str::random()]);
        Http::fake([self::ENDPOINT => Http::response(['results' => []])]);
        $terms = ['Pashupatinath Temple, Kathmandu', 'Boudhanath Stupa', 'Swayambhunath', 'Kathmandu Durbar Square',
            'Patan Durbar Square', 'Bhaktapur Durbar Square', 'Garden of Dreams', 'Phewa Lake, Pokhara', 'Sarangkot, Pokhara', 'Nagarkot'];
        foreach ($terms as $term) {
            $this->getJson(self::SEARCH.rawurlencode($term))->assertOk();
            Http::assertSent(fn (Request $request) => $request['text'] === $term);
            $this->travel(1)->second();
        }
        $path = self::SEARCH.'Nagarkot';
        $this->getJson($path)->assertOk();
        $this->getJson($path)->assertOk();
        $this->getJson($path)->assertTooManyRequests();
        Http::assertSentCount(10);
        $this->assertDatabaseCount('locations', 0);
    }

    public function test_manual_location_crud_requires_valid_coordinates_and_permission(): void
    {
        Http::fake();
        $path = '/studio/locations/records';
        $this->actingAs(User::factory()->create())->postJson($path, self::LOCATION)->assertForbidden();
        $this->postJson('/studio/photos/records', [])->assertForbidden();
        $this->signInPhotographer();
        $this->get("$path/create")->assertOk()->assertSee('data-editable', false);
        foreach ([[-91, 181], [91, -181], ['bad', null]] as [$latitude, $longitude]) {
            $this->postJson($path, compact('latitude', 'longitude') + self::LOCATION)->assertJsonValidationErrors(['latitude', 'longitude']);
        }
        $this->post($path, self::LOCATION)->assertSessionHasNoErrors();
        $location = Location::sole();
        $path .= '/'.$location->id;
        $this->get($path)->assertOk()->assertSee('27.6731234');
        $this->get("$path/edit")->assertOk()->assertSee('85.3253456');
        $this->patch($path, ['latitude' => 27.67] + self::LOCATION)->assertSessionHasNoErrors();
        $this->assertSame(27.67, (float) $location->fresh()->latitude);
        $this->delete($path)->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
        Http::assertNothingSent();
    }

    public function test_package_and_location_show_saved_meeting_details_without_provider_calls(): void
    {
        Http::fake();
        $p = Package::factory()->create();
        $place = $p->location;
        $this->get('/places?q=Ason')->assertOk()->assertSee($place->name);
        foreach (["/places/$place->id", "/shoots/$p->slug"] as $path) {
            $this->get($path)->assertOk()->assertSee($place->address)->assertSee($place->instructions)
                ->assertSee('data-lat="'.$place->latitude.'"', false)->assertSee('data-lng="'.$place->longitude.'"', false)
                ->assertSee('OpenFreeMap')->assertSee('Check availability');
        }
        $this->actingAs($p->photographer)->deleteJson("/studio/locations/records/$place->id")->assertJsonValidationErrors('record');
        $this->assertTrue($place->packages()->sole()->is($p));
        Http::assertNothingSent();
    }

    public function test_saved_location_cannot_be_deleted_until_the_customer_removes_it(): void
    {
        $place = Location::create(self::LOCATION);
        $customer = User::factory()->create();
        $this->actingAs($customer)->postJson("/saved/places/$place->id")->assertJsonPath('saved', true);
        $this->signInPhotographer();
        $this->deleteJson("/studio/locations/records/$place->id")->assertJsonValidationErrors('record');
        $this->actingAs($customer)->postJson("/saved/places/$place->id")->assertJsonPath('saved', false);
        $this->assertDatabaseCount('saved_locations', 0);
    }

    public function test_booking_preserves_original_meeting_point_when_the_location_changes(): void
    {
        Http::fake();
        $this->seed();
        $owner = User::sole();
        $owner->markEmailAsVerified();
        $package = $owner->packages()->oldest('id')->firstOrFail();
        $slot = $owner->slots()->oldest('start')->firstOrFail();
        $path = "/shoots/$package->slug/book";
        $this->actingAs(User::factory()->create())->get($path)->assertOk()->assertSee($package->location->instructions);
        $this->post("$path/review", ['date' => $slot->start->setTimezone('Asia/Kathmandu')->toDateString(),
            'slot' => $slot->id, 'name' => 'Visitor', 'phone' => '12345678'])->assertOk();
        $this->postJson($path, ['token' => session('requestDraft.token')])->assertCreated();
        $this->actingAs($owner)->patch("/studio/locations/records/$package->location_id", self::LOCATION)->assertSessionHasNoErrors();
        $this->assertSame(self::LOCATION['name'], $package->location->fresh()->name);
        $this->assertStringContainsString($package->location->instructions, Booking::sole()->meeting);
        Http::assertNothingSent();
    }
}
