<?php

namespace App\Services;

use App\Mail\AccessCode;
use App\Models\EmailChallenge;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

class EmailCodes
{
    public function checkDelivery(): void
    {
        if (! app()->runningUnitTests() && config('mail.default') !== 'smtp') {
            throw ValidationException::withMessages(['email' => 'Email delivery needs SMTP setup. Please try again later.']);
        }
    }

    public function send(User $user, string $purpose): void
    {
        $this->checkDelivery();
        $code = (string) random_int(100000, 999999);
        $challenge = DB::transaction(function () use ($user, $purpose, $code) {
            User::lockForUpdate()->findOrFail($user->id);
            if ($user->challenges()->where('created_at', '>', now()->subMinute())->exists()) {
                throw ValidationException::withMessages(['code' => 'Wait one minute before requesting another code.']);
            }
            if ($user->challenges()->where('created_at', '>', now()->subHour())->count() >= 6) {
                throw ValidationException::withMessages(['code' => 'Email limit reached. Try again later.']);
            }
            $user->challenges()->whereNull('consumed_at')->update(['consumed_at' => now()]);

            return $user->challenges()->create(['purpose' => $purpose, 'digest' => Hash::make($code), 'expires_at' => now()->addMinutes(5)]);
        });
        session(['challenge' => $challenge->id]);
        try {
            Mail::to($user)->send(new AccessCode($code, $purpose));
        } catch (\Throwable) {
            $challenge->update(['consumed_at' => now()]);
            throw ValidationException::withMessages(['email' => 'Email delivery failed. Please try again in one minute.']);
        }
    }

    public function consume(int $id, string $code): ?User
    {
        return DB::transaction(function () use ($id, $code) {
            $target = EmailChallenge::find($id);
            if (! $target) {
                return null;
            }
            $user = User::lockForUpdate()->findOrFail($target->user_id);
            $c = $user->challenges()->lockForUpdate()->find($id);
            if (! $c || $c->consumed_at || $c->attempts >= 5 || $c->expires_at->lte(now())) {
                return null;
            }
            if (! Hash::check($code, $c->digest)) {
                $c->increment('attempts');

                return null;
            }
            $c->update(['consumed_at' => now()]);
            if ($c->purpose === 'verify') {
                $user->markEmailAsVerified();
            }

            return $user->hasVerifiedEmail() ? $user : null;
        });
    }
}
