<?php

namespace Tests\Feature;

use App\Mail\AccessCode;
use App\Models\User;
use App\Services\Reservations;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class StudioOwnerTest extends TestCase
{
    private const PASSWORD_PROMPT = 'New private password (12-72 characters)';

    private function claim(string $password): User
    {
        $this->artisan('studio:owner')
            ->expectsQuestion('Public photographer name', 'Test Photographer')
            ->expectsQuestion('Owner email', 'Studio@Example.org')
            ->expectsQuestion(self::PASSWORD_PROMPT, $password)
            ->expectsQuestion('Confirm password', $password)
            ->expectsOutputToContain('Photographer account ready.')
            ->assertSuccessful();

        return User::whereRole('photographer_admin')->sole();
    }

    public function test_owner_is_created_once_with_a_hashed_password_and_unverified_email(): void
    {
        Mail::fake();
        $password = Str::random(12);
        $owner = $this->claim($password);
        $this->assertSame('studio@example.org', $owner->email);
        $this->assertSame('Test Photographer', $owner->name);
        $this->assertFalse($owner->hasVerifiedEmail());
        $this->assertTrue(Hash::check($password, $owner->password));
        $this->assertArrayNotHasKey('password', $owner->toArray());
        $this->artisan('studio:owner')->expectsOutputToContain('Owner already configured.')->assertFailed();
        $this->assertTrue($owner->is(User::sole()));
        $this->assertTrue(Hash::check($password, $owner->fresh()->password));
        Mail::assertNothingSent();
    }

    public function test_bad_name_invalid_reserved_and_duplicate_emails_retry_before_password(): void
    {
        $customer = User::factory()->create();
        $password = Str::random(72);
        $this->artisan('studio:owner')
            ->expectsQuestion('Public photographer name', ' ')
            ->expectsOutputToContain('name field is required')
            ->expectsQuestion('Public photographer name', 'Studio')
            ->expectsQuestion('Owner email', 'malformed')
            ->expectsOutputToContain('valid email address')
            ->expectsQuestion('Owner email', 'reserved@example.invalid')
            ->expectsOutputToContain('domain is reserved')
            ->expectsQuestion('Owner email', strtoupper($customer->email))
            ->expectsOutputToContain('email has already been taken')
            ->expectsQuestion('Owner email', 'studio@example.org')
            ->expectsQuestion(self::PASSWORD_PROMPT, $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $this->assertFalse($customer->fresh()->isStudio());
        $this->assertTrue(Hash::check($password, User::whereRole('photographer_admin')->sole()->password));
    }

    public function test_only_valid_passwords_trigger_confirmation_and_mismatch_retries_both(): void
    {
        $password = Str::random(24);
        $this->artisan('studio:owner')
            ->expectsQuestion('Public photographer name', 'Studio')
            ->expectsQuestion('Owner email', 'studio@example.org')
            ->expectsQuestion(self::PASSWORD_PROMPT, Str::random(11))
            ->expectsOutputToContain('at least 12 characters')
            ->expectsQuestion(self::PASSWORD_PROMPT, Str::random(73))
            ->expectsOutputToContain('greater than 72 characters')
            ->expectsQuestion(self::PASSWORD_PROMPT, str_repeat('é', 37))
            ->expectsOutputToContain('72 bytes')
            ->expectsQuestion(self::PASSWORD_PROMPT, $password)
            ->expectsQuestion('Confirm password', Str::random(18))
            ->expectsOutputToContain('Passwords do not match')
            ->expectsQuestion(self::PASSWORD_PROMPT, $password)
            ->expectsQuestion('Confirm password', $password)
            ->assertSuccessful();

        $this->assertTrue(Hash::check($password, User::sole()->password));
    }

    public function test_claim_preserves_seeded_photographer_packages_photos_slots_and_booking(): void
    {
        $this->seed();
        $placeholder = User::sole();
        $package = $placeholder->packages()->firstOrFail();
        $photo = $package->photos()->sole();
        $slot = $placeholder->slots()->whereStatus('open')->oldest('start')->firstOrFail();
        $customer = User::factory()->create();
        $reservations = app(Reservations::class);
        $booking = $reservations->reserve($customer, $package, (string) Str::uuid(), [
            'package' => $package->id, 'user' => $customer->id, 'quote' => $reservations->quote($package, $slot),
            'data' => ['date' => $slot->start->setTimezone('Asia/Kathmandu')->toDateString(), 'slot' => $slot->id, 'name' => 'Test', 'phone' => '12345678'],
        ]);

        $owner = $this->claim(Str::random(20));
        $this->assertTrue($placeholder->is($owner));
        $this->assertTrue($package->fresh()->photographer->is($owner));
        $this->assertTrue($package->photos()->sole()->is($photo));
        $this->assertTrue($owner->slots()->whereKey($slot)->exists());
        $this->assertTrue($slot->bookings()->sole()->is($booking));
        $this->assertTrue($booking->fresh()->package->is($package));
    }

    public function test_first_owner_login_requires_email_verification_then_allows_dashboard_and_logout(): void
    {
        Mail::fake();
        $password = ' '.Str::random(20).' ';
        $owner = $this->claim($password);
        $email = $owner->email;
        $this->post('/email/code', compact('email'))->assertSessionHasErrors('email');
        $this->post('/email/signin', compact('email', 'password'))->assertRedirectToRoute('verification.notice');
        $this->assertGuest();
        Mail::assertSent(AccessCode::class, fn (AccessCode $mail) => $mail->hasTo($email));
        $this->post('/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertGuest();
        $session = session()->getId();
        $this->post('/verify', ['code' => Mail::sent(AccessCode::class)->sole()->code])
            ->assertRedirectToRoute('studio')->assertSessionMissing('challenge');
        $this->assertNotSame($session, session()->getId());
        $this->assertAuthenticatedAs($owner);
        $this->assertTrue($owner->fresh()->hasVerifiedEmail());
        $this->get('/studio')->assertOk();
        $this->post('/logout')->assertRedirectToRoute('home');
        $this->assertGuest();
        $this->get('/studio')->assertRedirectToRoute('login');
        $this->post('/email/signin', compact('email', 'password'))->assertRedirectToRoute('studio');
        Mail::assertSentCount(1);
    }

    public function test_password_reset_keeps_the_owner_minimum_and_revokes_pending_codes(): void
    {
        Mail::fake();
        $password = Str::random(16);
        $owner = $this->claim($password);
        $email = $owner->email;
        $this->post('/email/signin', compact('email', 'password'))->assertRedirectToRoute('verification.notice');
        $token = Password::createToken($owner);
        $short = Str::random(11);
        $this->post('/reset', compact('email', 'token') + ['password' => $short, 'password_confirmation' => $short])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check($password, $owner->fresh()->password));
        $replacement = Str::random(12);
        $this->post('/reset', compact('email', 'token') + ['password' => $replacement, 'password_confirmation' => $replacement])->assertRedirect('/email/signin');
        $this->assertTrue(Hash::check($replacement, $owner->fresh()->password));
        $this->post('/verify', ['code' => Mail::sent(AccessCode::class)->sole()->code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_customer_cannot_open_dashboard_or_create_studio_records(): void
    {
        $this->actingAs(User::factory()->create());
        $this->get('/studio')->assertForbidden();
        $this->post('/studio/categories/records', ['name' => 'Forbidden'])->assertForbidden();
        $this->assertDatabaseCount('categories', 0);
    }
}
