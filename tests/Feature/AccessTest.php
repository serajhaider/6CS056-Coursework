<?php

namespace Tests\Feature;

use App\Mail\AccessCode;
use App\Models\EmailChallenge;
use App\Models\Package;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as GoogleUser;
use Tests\TestCase;

class AccessTest extends TestCase
{
    public function test_five_wrong_codes_lock_one_challenge_and_resend_allows_login(): void
    {
        Mail::fake();
        $this->freezeTime();
        $user = User::factory()->create();
        $this->post('/email/code', ['email' => $user->email])->assertRedirectToRoute('verification.notice');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->post('/verify', ['code' => Mail::sent(AccessCode::class)->first()->code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/resend')->assertRedirectToRoute('verification.notice');
        $this->post('/verify', ['code' => Mail::sent(AccessCode::class)->last()->code])->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_mail_failure_invalidates_challenge(): void
    {
        $user = User::factory()->create();
        Mail::shouldReceive('to')->once()->andReturnSelf();
        Mail::shouldReceive('send')->once()->andThrow(new \RuntimeException('Delivery failed'));
        $this->post('/email/code', ['email' => $user->email])->assertSessionHasErrors('email');
        $this->assertNotNull(EmailChallenge::sole()->consumed_at);
        $this->assertGuest();
    }

    public function test_signin_requests_are_throttled(): void
    {
        for ($i = 0; $i < 8; $i++) {
            $this->postJson('/email/signin', [])->assertUnprocessable();
        }
        $this->postJson('/email/signin', [])->assertTooManyRequests();
    }

    public function test_google_subject_cannot_claim_an_existing_email_without_confirmation(): void
    {
        config(['services.google.client_id' => 'test', 'services.google.client_secret' => 'local', 'services.google.redirect' => 'https://example.test/google/callback']);
        $user = User::factory()->create();
        $identity = (new GoogleUser)->setRaw(['email_verified' => true])->map(['id' => 'test-id', 'email' => $user->email, 'name' => 'External']);
        Socialite::fake('google', $identity);
        $this->get('/google/callback?code=local')->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->assertNull($user->fresh()->google_id);
        $this->actingAs($user)->post('/google')->assertRedirect();
        $this->get('/google/callback?code=local')->assertRedirectToRoute('account');
        $this->assertSame('test-id', $user->fresh()->google_id);
        $this->post('/logout');
        $this->get('/google/callback?code=local')->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_google_verification_is_required_and_registration_is_always_customer(): void
    {
        config(['services.google.client_id' => 'test']);
        $identity = (new GoogleUser)->map(['id' => 'subject', 'email' => 'new@example.org', 'name' => 'Visitor']);
        Socialite::fake('google', $identity->setRaw(['email_verified' => false]));
        $this->get('/google/callback?code=local')->assertRedirectToRoute('login');
        $this->assertDatabaseCount('users', 0);
        Socialite::fake('google', $identity->setRaw(['email_verified' => true]));
        $this->get('/google/callback?code=local')->assertRedirectToRoute('home');
        $this->assertSame('customer', User::sole()->role);
    }

    public function test_saved_records_and_profile_are_account_scoped(): void
    {
        $p = Package::factory()->create();
        $customer = User::factory()->create();
        $this->getJson('/saved')->assertUnauthorized();
        $this->actingAs(User::factory()->unverified()->create())->postJson("/saved/shoots/$p->id")->assertForbidden();
        $this->actingAs($customer)->postJson("/saved/shoots/$p->id")->assertJsonPath('saved', true);
        $this->postJson("/saved/places/$p->location_id")->assertJsonPath('saved', true);
        $this->patch('/account', ['name' => 'New name', 'role' => 'photographer_admin'])->assertRedirect();
        $this->assertSame('customer', $customer->fresh()->role);
        $this->get('/saved')->assertOk()->assertSee($p->title);
        $this->actingAs(User::factory()->create())->get('/saved')->assertDontSee($p->title);
        $this->actingAs($customer)->postJson("/saved/shoots/$p->id")->assertJsonPath('saved', false);
        $this->assertDatabaseCount('favourites', 0);
    }
}
