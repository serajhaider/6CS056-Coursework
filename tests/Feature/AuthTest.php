<?php

namespace Tests\Feature;

use App\Mail\AccessCode;
use App\Models\EmailChallenge;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthTest extends TestCase
{
    public function test_registration_cannot_assign_role_and_code_works_only_once(): void
    {
        Mail::fake();
        $this->get('/saved')->assertRedirectToRoute('login');
        $this->post('/email/register', ['name' => 'Visitor', 'email' => 'Visitor@example.org', 'password' => 'unpublished-secret', 'password_confirmation' => 'unpublished-secret', 'role' => 'photographer_admin'])->assertRedirectToRoute('verification.notice');
        $user = User::sole();
        $this->assertSame('customer', $user->role);
        $this->assertGuest();
        Mail::assertSent(AccessCode::class, fn ($m) => $m->hasTo('visitor@example.org'));
        $code = Mail::sent(AccessCode::class)->first()->code;
        $c = EmailChallenge::sole();
        $this->assertNotSame($code, $c->digest);
        $this->post('/verify', ['code' => '000000'])->assertSessionHasErrors('code');
        $this->post('/verify', ['code' => $code])->assertRedirectToRoute('saved');
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->post('/logout')->assertRedirectToRoute('home');
        $this->withSession(['challenge' => $c->id])->post('/verify', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_password_and_code_signin_respect_cooldown_and_expiry(): void
    {
        Mail::fake();
        $this->freezeTime();
        $user = User::factory()->create();
        $email = $user->email;
        $this->post('/email/signin', compact('email') + ['password' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/email/code', compact('email'))->assertRedirectToRoute('verification.notice');
        $this->post('/resend')->assertSessionHasErrors('code');
        $this->travel(61)->seconds();
        $this->post('/resend')->assertRedirectToRoute('verification.notice');
        $this->assertNotNull(EmailChallenge::first()->consumed_at);
        $this->travel(6)->minutes();
        $this->post('/verify', ['code' => Mail::sent(AccessCode::class)->last()->code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->post('/email/signin', compact('email') + ['password' => 'password'])->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($user);
    }

    public function test_rendered_code_expires_at_five_minutes_and_resend_is_limited(): void
    {
        $this->freezeSecond();
        $user = User::factory()->create();
        $this->post('/email/code', ['email' => $user->email])->assertRedirectToRoute('verification.notice');

        // Exercise the actual mail template through the in-memory transport.
        $messages = Mail::mailer('array')->getSymfonyTransport()->messages();
        $message = $messages->sole()->getOriginalMessage();
        $this->assertTrue($message->getTo()[0]->getAddress() === $user->email);
        $this->assertSame(1, preg_match('/\b[0-9]{6}\b/', $message->getTextBody(), $matches));
        $this->travel(5)->minutes();
        $this->post('/verify', ['code' => $matches[0]])->assertSessionHasErrors('code');
        $this->assertGuest();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/resend')->assertRedirectToRoute('verification.notice');
            $this->travel(2)->minutes();
        }
        $this->post('/resend')->assertSessionHasErrors('code');
        $this->assertCount(6, $messages);
        $this->assertSame(1, EmailChallenge::whereNull('consumed_at')->count());
    }

    public function test_password_reset_and_google_denial(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->get('/google/callback?error=denied')->assertRedirectToRoute('login');
        $this->assertGuest();
        $this->post('/forgot', ['email' => $user->email])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $token = Notification::sent($user, ResetPassword::class)->first()->token;
        $this->post('/reset', ['email' => $user->email, 'token' => $token, 'password' => 'replacement-password', 'password_confirmation' => 'replacement-password'])->assertRedirect('/email/signin');
        $this->assertTrue(Hash::check('replacement-password', $user->fresh()->password));
    }

    public function test_signin_pages_and_account_render(): void
    {
        foreach (['/login', '/email/signin', '/email/register', '/email/code', '/verify', '/forgot'] as $path) {
            $this->get($path)->assertOk();
        }
        $this->actingAs(User::factory()->create())->get('/account')->assertOk();
        $this->get('/saved')->assertOk();
    }
}
