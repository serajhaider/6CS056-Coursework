<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Console\Question\Question;

class StudioOwner extends Command
{
    protected $signature = 'studio:owner';

    protected $description = 'Privately claim the studio once, from a trusted terminal';

    public function handle(): int
    {
        if (! $this->input->isInteractive() || (! app()->runningUnitTests() && ! stream_isatty(STDIN))) {
            $this->error('Run php artisan studio:owner directly in an interactive terminal.');

            return self::FAILURE;
        }

        if (! $this->canClaim(User::whereRole('photographer_admin')->first())) {
            return self::FAILURE;
        }

        try {
            do {
                $name = trim((string) $this->ask('Public photographer name'));
            } while (! $this->valid('name', $name, ['required', 'string', 'max:80']));

            do {
                $email = strtolower(trim((string) $this->ask('Owner email')));
            } while (! $this->valid('email', $email, [
                'required', 'email', 'max:254', 'not_regex:/\.invalid$/i', 'unique:users,email',
            ]));

            $password = $this->confirmedPassword();
        } catch (RuntimeException) {
            $this->error('Input interrupted or hidden input unavailable. Use an interactive terminal with stty.');

            return self::FAILURE;
        }

        try {
            $saved = DB::transaction(function () use ($name, $email, $password): bool {
                // Recheck under lock in case another terminal claimed the studio during the prompts.
                $owner = User::whereRole('photographer_admin')->lockForUpdate()->first();
                if (! $this->canClaim($owner)) {
                    return false;
                }

                $owner ??= new User;
                $owner->fill(compact('name', 'email', 'password'));
                $owner->role = 'photographer_admin';
                $owner->email_verified_at = null;

                return $owner->save();
            }, 3);
        } catch (UniqueConstraintViolationException) {
            $this->error('The owner or email was registered in another session. No changes were made.');

            return self::FAILURE;
        }

        if (! $saved) {
            return self::FAILURE;
        }

        $this->info('Photographer account ready. Sign in with your email and password, then enter the verification code to open the studio.');

        return self::SUCCESS;
    }

    private function canClaim(?User $owner): bool
    {
        if (! $owner || (str_ends_with($owner->email, '@example.invalid') && ! $owner->hasVerifiedEmail() && $owner->google_id === null)) {
            return true;
        }

        $this->error('Owner already configured. Use password reset.');

        return false;
    }

    private function valid(string $field, string $value, array $rules): bool
    {
        $check = Validator::make([$field => $value], [$field => ['bail', ...$rules]], [
            'email.not_regex' => 'Use a deliverable email address. The .invalid domain is reserved.',
        ]);
        if ($check->fails()) {
            $this->error($check->errors()->first());

            return false;
        }

        return true;
    }

    private function confirmedPassword(): string
    {
        while (true) {
            $password = $this->hiddenInput('New private password (12-72 characters)');
            if (! $this->valid('password', $password, User::passwordRules(studio: true))) {
                continue;
            }
            if ($password === $this->hiddenInput('Confirm password')) {
                return $password;
            }
            $this->error('Passwords do not match. Enter both passwords again.');
        }
    }

    private function hiddenInput(string $prompt): string
    {
        // Preserve spaces as on the sign-in form. Never fall back to visible input.
        $question = (new Question($prompt))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);

        return rtrim((string) $this->output->askQuestion($question), "\r\n");
    }
}
