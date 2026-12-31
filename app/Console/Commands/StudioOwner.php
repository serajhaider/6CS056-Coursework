<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class StudioOwner extends Command
{
    protected $signature = 'studio:owner';

    protected $description = 'Privately claim the studio once, from a trusted terminal';

    public function handle(): int
    {
        if (! $this->input->isInteractive()) {
            return self::FAILURE;
        }
        $name = $this->ask('Public photographer name');
        $email = strtolower(trim((string) $this->ask('Owner email')));
        $password = $this->secret('New private password (12+ characters)');
        $check = Validator::make(compact('name', 'email', 'password'), ['name' => 'required|string|max:80', 'email' => 'required|email|max:254|unique:users,email|not_regex:/\.invalid$/i', 'password' => 'required|string|min:12|max:72']);
        if ($check->fails() || $password !== $this->secret('Confirm password')) {
            $this->error('Check your name, unique email and matching passwords.');

            return self::FAILURE;
        }

        return DB::transaction(function () use ($name, $email, $password) {
            $owner = User::whereRole('photographer_admin')->lockForUpdate()->first() ?? new User;
            if ($owner->exists && ! str_ends_with($owner->email, '@example.invalid')) {
                $this->error('Owner already configured. Use password reset.');

                return self::FAILURE;
            }
            $owner->fill(compact('name', 'email', 'password'));
            $owner->role = 'photographer_admin';
            $owner->email_verified_at = null;
            $owner->save();
            $this->info('Owner configured. Sign in and verify your email.');

            return self::SUCCESS;
        });
    }
}
