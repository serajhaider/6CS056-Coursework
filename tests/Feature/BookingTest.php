<?php

namespace Tests\Feature;

use App\Models\AvailabilitySlot;
use App\Models\Booking;
use App\Models\Package;
use App\Models\User;
use Tests\TestCase;

class BookingTest extends TestCase
{
    private const PATH = '/shoots/kathmandu-heritage-walk/book';

    private function prepareBooking(): array
    {
        $this->travelTo('2027-01-01 00:00:00');
        $this->seed();
        $user = User::factory()->create();
        $this->actingAs($user);

        return ['slot' => AvailabilitySlot::first()->id, 'date' => '2027-01-02', 'name' => 'Customer', 'phone' => '+977 9812312345', 'price' => 1, 'status' => 'approved', 'user_id' => 1, 'note' => '<script>bad()</script>'];
    }

    private function requestShoot(array $data): Booking
    {
        $this->post(self::PATH.'/review', $data)->assertOk()->assertDontSee('<script>bad()', false);
        $token = session('requestDraft.token');
        $this->postJson(self::PATH, compact('token'))->assertCreated();

        return Booking::whereToken($token)->sole();
    }

    public function test_time_required_and_forged_fields_are_ignored(): void
    {
        $this->get(self::PATH)->assertRedirectToRoute('login');
        $data = $this->prepareBooking();
        $this->get(self::PATH)->assertOk();
        $this->post(self::PATH.'/review', ['slot' => ''] + $data)->assertSessionHasErrors(['slot' => 'Choose an available time to continue.']);
        $this->assertDatabaseCount('bookings', 0);
        $customer = auth()->id();
        $b = $this->requestShoot($data);
        $this->assertSame($customer, $b->user_id);
        $this->assertSame('pending', $b->status);
        $this->assertSame(8000, $b->price);
        $this->assertSame('01:15', $b->start->format('H:i'));
        $this->postJson(self::PATH, ['token' => $b->token])->assertOk();
        $this->assertDatabaseCount('bookings', 1);
        $b->package->update(['price' => 9999]);
        $this->get('/bookings')->assertOk()->assertSee($b->reference);
        $this->get("/bookings/$b->id")->assertOk()->assertSee('NPR 8,000');
        $this->actingAs(User::factory()->create())->get("/bookings/$b->id")->assertForbidden();
        $this->patch("/bookings/$b->id", ['decision' => 'cancelled'])->assertForbidden();
        $this->patch("/bookings/$b->id", ['decision' => 'approved'])->assertForbidden();
    }

    public function test_decline_and_cancellation_release_the_slot_for_rebooking(): void
    {
        $data = $this->prepareBooking();
        $user = auth()->user();
        $b = $this->requestShoot($data);
        $owner = $b->package->photographer;
        $owner->markEmailAsVerified();
        $this->actingAs($owner)->get('/studio')->assertOk()->assertSee($b->reference);
        $this->patch("/bookings/$b->id", ['decision' => 'declined'])->assertRedirect();
        $this->assertNotNull($b->fresh()->declined_at);
        $this->patch("/bookings/$b->id", ['decision' => 'approved'])->assertConflict();
        $this->actingAs($user);
        $second = $this->requestShoot($data);
        $this->actingAs($owner)->patch("/bookings/$second->id", ['decision' => 'approved'])->assertRedirect();
        $this->patch("/bookings/$second->id", ['decision' => 'completed'])->assertConflict();
        $this->actingAs($user)->get("/bookings/$second->id")->assertOk()->assertSee('Approved');
        $this->post('/shoots/boudha-morning/book/review', $data)->assertSessionHasErrors('slot');
        $this->patch("/bookings/$second->id", ['decision' => 'cancelled'])->assertRedirect();
        $this->assertNotNull($second->fresh()->cancelled_at);
        $this->requestShoot($data);
        $this->assertDatabaseCount('bookings', 3);
    }

    public function test_changed_or_held_time_returns_conflict(): void
    {
        $data = $this->prepareBooking();
        $this->post(self::PATH.'/review', $data)->assertOk();
        $draft = session('requestDraft');
        Package::whereSlug('kathmandu-heritage-walk')->update(['price' => 12345]);
        $this->postJson(self::PATH, ['token' => $draft['token']])->assertConflict();
        $this->assertDatabaseCount('bookings', 0);
    }
}
