<?php

namespace App\Http\Controllers;

use App\Models\EmailChallenge;
use App\Models\Package;
use App\Models\User;
use App\Services\EmailCodes;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    public function __construct(private EmailCodes $codes) {}

    public function login(Request $r): View
    {
        if ($p = Package::whereActive(true)->find($r->integer('shoot'))) {
            session(['url.intended' => route('package', $p->slug)]);
        }

        return view('auth', ['mode' => 'choices']);
    }

    public function submit(Request $r): RedirectResponse
    {
        $mode = $r->route('mode');
        $rules = ['email' => 'required|email|max:254'];
        if ($mode === 'register') {
            $rules += ['name' => 'required|string|max:80', 'password' => [...User::passwordRules(), 'confirmed']];
            $rules['email'] .= '|unique:users,email';
        } elseif ($mode === 'signin') {
            $rules['password'] = 'required|string|max:72';
        }
        if (is_string($r->input('email'))) {
            $r->merge(['email' => strtolower($r->input('email'))]);
        }
        $data = $r->validate($rules);

        if ($mode === 'register') {
            $this->codes->checkDelivery();
            $user = User::create($data);
        } else {
            $user = User::whereEmail($data['email'])->first();
            if (! $user || str_ends_with($user->email, '@example.invalid') || ($mode === 'signin' && ! Auth::validate($data))) {
                throw ValidationException::withMessages(['email' => 'Check your email and sign-in details.']);
            }
            if ($mode === 'code' && ! $user->hasVerifiedEmail()) {
                throw ValidationException::withMessages(['email' => 'Sign in with your password to finish verification or reset it first.']);
            }
            if ($mode === 'signin' && $user->hasVerifiedEmail()) {
                return $this->finish($r, $user);
            }
        }
        $this->codes->send($user, $mode === 'code' ? 'login' : 'verify');

        return to_route('verification.notice');
    }

    public function resend(): RedirectResponse
    {
        $c = EmailChallenge::findOrFail((int) session('challenge'));
        $this->codes->send($c->user, $c->purpose);

        return to_route('verification.notice')->with('status', 'New code sent. The previous code expired.');
    }

    public function verify(Request $r): RedirectResponse
    {
        $data = $r->validate(['code' => 'required|digits:6']);
        $user = $this->codes->consume((int) session('challenge'), $data['code']);
        if (! $user) {
            return back()->withErrors(['code' => 'Incorrect or expired code. Try again or request a new one.']);
        }

        return $this->finish($r, $user);
    }

    private function finish(Request $r, User $user): RedirectResponse
    {
        Auth::login($user);
        $r->session()->regenerate();
        $r->session()->forget(['challenge', 'link_google']);
        $next = $r->session()->pull('url.intended');

        return is_string($next) && str_starts_with($next, url('/').'/') ? redirect()->to($next) : to_route($user->isStudio() ? 'studio' : 'home');
    }

    public function forgot(Request $r): RedirectResponse
    {
        $this->codes->checkDelivery();
        $data = $r->validate(['email' => 'required|email']);
        try {
            Password::sendResetLink($data);
        } catch (\Throwable) {
            return back()->withErrors(['email' => 'Mail unavailable. Try again later.']);
        }

        return back()->with('status', 'If the account exists, check your inbox for reset instructions.');
    }

    public function reset(Request $r): RedirectResponse
    {
        $data = $r->validate(['email' => 'required|email', 'token' => 'required|string', 'password' => [...User::passwordRules(), 'confirmed']]);
        $result = Password::reset($data, function (User $user, string $password) {
            if ($user->isStudio()) {
                validator(compact('password'), ['password' => User::passwordRules(studio: true)])->validate();
            }
            $user->password = $password;
            $user->setRememberToken(Str::random(60));
            $user->save();
            $user->challenges()->update(['consumed_at' => now()]);
            if (config('session.driver') === 'database') {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
        });

        return $result === Password::PasswordReset ? to_route('email', ['mode' => 'signin'])->with('status', 'Password updated.') : back()->withErrors(['email' => __($result)]);
    }

    public function google(Request $r): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret') || ! config('services.google.redirect')) {
            return $this->googleError();
        }
        $r->session()->put('link_google', $r->user()?->id);
        try {
            return Socialite::driver('google')->redirect();
        } catch (\Throwable) {
            return $this->googleError();
        }
    }

    private function googleError(): RedirectResponse
    {
        return to_route(auth()->check() ? 'account' : 'login')->withErrors(['email' => 'Google sign-in unavailable or cancelled. Continue with email.']);
    }

    public function callback(Request $r): RedirectResponse
    {
        $link = $r->session()->pull('link_google');
        try {
            if ($r->has('error') || ! $r->filled('code') || ! config('services.google.client_id')) {
                return $this->googleError();
            }
            $provider = Socialite::driver('google')->user();
            $id = (string) $provider->getId();
            $email = strtolower((string) $provider->getEmail());
            if (! $id || ! filter_var($email, FILTER_VALIDATE_EMAIL) || ($provider->getRaw()['email_verified'] ?? null) !== true) {
                return $this->googleError();
            }
            $user = User::whereGoogleId($id)->first();
            if ($link || $r->user()) {
                if (! $link || $r->user()?->id !== $link || $r->user()->email !== $email || $user || $r->user()->google_id) {
                    return $this->googleError();
                }
                $r->user()->forceFill(['google_id' => $id])->save();

                return to_route('account')->with('status', 'Google connected.');
            }
            if (! $user) {
                if (User::whereEmail($email)->exists()) {
                    return to_route('login')->withErrors(['email' => 'Sign in by email first, then connect Google from Account.']);
                }
                $user = new User(['email' => $email, 'name' => Str::limit($provider->getName() ?: 'Customer', 80, ''), 'password' => Str::random(60)]);
                $user->google_id = $id;
                $user->email_verified_at = now();
                $user->save();
            }
            if (! $user->hasVerifiedEmail()) {
                return $this->googleError();
            }

            return $this->finish($r, $user);
        } catch (\Throwable) {
            return $this->googleError();
        }
    }

    public function logout(Request $r): RedirectResponse
    {
        Auth::logout();
        $r->session()->invalidate();
        $r->session()->regenerateToken();

        return to_route('home');
    }
}
