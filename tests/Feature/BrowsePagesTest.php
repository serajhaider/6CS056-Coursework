<?php

namespace Tests\Feature;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Location;
use App\Models\Package;
use App\Models\User;
use Tests\TestCase;

class BrowsePagesTest extends TestCase
{
    public function test_home_displays_locations_and_public_shoots_with_no_invented_availability(): void
    {
        $this->seed();
        $this->get('/')->assertOk()->assertSee('Explore by location')
            ->assertSee('id="home-places"', false)->assertSee('Boudha Morning')
            ->assertViewHas('destinations', fn ($rows) => $rows->count() === 7)
            ->assertViewHas('shoots', fn ($rows) => $rows->count() === 6);
        $this->get('/places')->assertOk()->assertSee('Six ideas for a photo walk')
            ->assertSee('Use my location')->assertSee('Phewa Lake');
        $place = Location::whereName('Pashupatinath')->sole();
        $this->get("/places/$place->id")->assertOk()->assertSee('No shoots are listed here yet')
            ->assertDontSee('Check availability');
    }

    public function test_hidden_shoots_are_excluded_from_location_previews_and_recommendations(): void
    {
        $this->seed();
        $shoot = Package::whereSlug('boudha-morning')->sole();
        $shoot->update(['active' => false]);
        $this->get('/')->assertOk()->assertDontSee($shoot->title)
            ->assertViewHas('destinations', function ($places) use ($shoot) {
                $place = $places->find($shoot->location_id);

                return $place->packages_count === 0 && $place->packages->isEmpty();
            });
        $this->actingAs(User::factory()->create())->get('/bookings')
            ->assertOk()->assertSee('No bookings yet')->assertDontSee($shoot->title);
    }

    public function test_explore_supports_more_results_and_the_displayed_style_names(): void
    {
        $this->seed();
        $this->get('/explore')->assertOk()->assertSee('data-more', false);
        $this->getJson('/explore?page=2')->assertOk()->assertJsonPath('total', 7)
            ->assertJsonPath('html', fn ($html) => str_contains($html, 'Hillside Portraits') && ! str_contains($html, 'data-more'));
        $this->getJson('/explore?q=Heritage')->assertOk()->assertJsonPath('total', 3);
        $this->getJson('/explore?q=Tours')->assertOk()->assertJsonPath('total', 1);
    }

    public function test_saved_view_lists_a_customers_own_places_and_shoots(): void
    {
        $this->seed();
        $shoot = Package::whereSlug('boudha-morning')->sole();
        $place = Location::whereName('Pashupatinath')->sole();
        $this->actingAs(User::factory()->create());
        $this->postJson("/saved/places/$place->id")->assertJsonPath('saved', true);
        $this->postJson("/saved/shoots/$shoot->id")->assertJsonPath('saved', true);
        $this->get('/saved')->assertOk()->assertSee($place->address)->assertSee($shoot->title)
            ->assertSee(route('places.show', $place))
            ->assertViewHas('places', fn ($rows) => $rows->count() === 1);
        $this->actingAs(User::factory()->create())->get('/saved')->assertOk()
            ->assertDontSee($place->address)->assertDontSee($shoot->title)
            ->assertViewHas('places', fn ($rows) => $rows->isEmpty());
    }

    public function test_booking_filter_and_counts_are_private_and_keep_agreed_details(): void
    {
        $this->travelTo('2027-01-01 00:00:00');
        $this->seed();
        $this->actingAs(User::factory()->create());
        $path = '/shoots/kathmandu-heritage-walk/book';
        $this->post($path.'/review', [
            'slot' => AvailabilitySlot::first()->id, 'date' => '2027-01-02',
            'name' => 'Customer', 'phone' => '+977 9812312345',
        ])->assertOk();
        $this->postJson($path, ['token' => session('requestDraft.token')])->assertCreated();
        $booking = Booking::sole();
        $booking->package->update(['active' => false, 'price' => 10000]);
        $this->get('/bookings?status=pending')->assertOk()->assertSee($booking->reference)
            ->assertSee('NPR 8,000')->assertSee('retired-cover', false)
            ->assertViewHas('counts', fn ($counts) => $counts->get('pending') === 1);
        $this->get('/bookings?status=approved')->assertOk()->assertDontSee($booking->reference);
        $this->getJson('/bookings?status=unsupported')->assertUnprocessable();
        $this->actingAs(User::factory()->create())->get('/bookings')->assertOk()
            ->assertDontSee($booking->reference)->assertViewHas('counts', fn ($counts) => $counts->isEmpty());
    }
}
