<?php

namespace Tests\Feature;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Package;
use App\Models\PhotoWalk;
use App\Models\Review;
use App\Models\User;
use Tests\TestCase;

class ExtensionTest extends TestCase
{
    public function test_published_walk_reserves_time_and_limits_attendance(): void
    {
        $this->travelTo('2027-01-01');
        $this->seed();
        $owner = User::sole();
        $owner->markEmailAsVerified();
        $data = ['start' => '2027-01-02T07:00', 'end' => '2027-01-02T09:00', 'title' => 'Market walk', 'description' => 'A small group', 'capacity' => 1, 'location_id' => Package::first()->location_id, 'status' => 'published'];
        $this->actingAs($owner)->post('/studio/walks/records', $data)->assertSessionHasNoErrors();
        $walk = PhotoWalk::sole();
        $this->get('/explore')->assertOk()->assertSee('Market walk');
        $path = '/shoots/kathmandu-heritage-walk/slots?date=2027-01-02';
        $this->getJson($path)->assertJsonPath('count', 1);
        $a = User::factory()->create();
        $b = User::factory()->create();
        $this->actingAs($a)->post("/walks/$walk->id")->assertRedirectToRoute('bookings');
        $this->get('/bookings')->assertOk()->assertSee('Market walk');
        $this->post("/walks/$walk->id")->assertConflict();
        $this->actingAs($b)->post("/walks/$walk->id")->assertConflict();
        $this->delete("/walks/$walk->id")->assertNotFound();
        $this->actingAs($a)->delete("/walks/$walk->id")->assertRedirectToRoute('bookings');
        $this->actingAs($b)->postJson("/walks/$walk->id")->assertOk()->assertJsonPath('url', route('bookings'));
        $this->deleteJson("/walks/$walk->id")->assertOk()->assertJsonPath('url', route('explore'));
        $this->assertDatabaseCount('registrations', 0);
        $this->post("/walks/$walk->id")->assertRedirectToRoute('bookings');
        $this->actingAs($owner)->patch("/studio/walks/records/$walk->id", ['status' => 'cancelled'] + $data)->assertSessionHasNoErrors();
        $this->getJson($path)->assertJsonPath('count', 2);
    }

    public function test_reviews_require_completion_ownership_and_moderation(): void
    {
        $this->travelTo('2027-01-01');
        $this->seed();
        $owner = User::sole();
        $owner->markEmailAsVerified();
        $a = User::factory()->create();
        $path = '/shoots/kathmandu-heritage-walk';
        $this->actingAs($a)->post("$path/book/review", ['name' => 'Visitor', 'phone' => '12345678', 'slot' => AvailabilitySlot::first()->id, 'date' => '2027-01-02'])->assertOk();
        $this->post("$path/book", ['token' => session('requestDraft.token')])->assertRedirect();
        $b = Booking::sole();
        $url = "/bookings/$b->id";
        $data = ['rating' => 5, 'comment' => 'Test comment', 'published' => 1];
        $this->post("$url/reviews", $data)->assertForbidden();
        $this->actingAs($owner)->patch($url, ['decision' => 'approved'])->assertRedirect();
        $this->travel(2)->days();
        $this->patch($url, ['decision' => 'completed'])->assertRedirect();
        $this->actingAs($a)->get($url)->assertOk()->assertSee('Your review');
        $this->post("$url/reviews", $data)->assertRedirect();
        $this->post("$url/reviews", $data)->assertConflict();
        $review = Review::sole();
        $this->get($path)->assertDontSee('Test comment');
        $this->actingAs($owner)->post("/reviews/$review->id/moderate", ['published' => 1])->assertRedirect();
        $this->get($path)->assertOk()->assertSee('Test comment')->assertSee('5.0 (1)');
        $this->actingAs(User::factory()->create())->delete("/reviews/$review->id")->assertForbidden();
        $this->actingAs($a)->patch("/reviews/$review->id", ['rating' => 4] + $data)->assertRedirect();
        $this->assertFalse((bool) $review->fresh()->published);
        $this->delete("/reviews/$review->id")->assertRedirect();
        $this->assertModelMissing($review);
    }
}
