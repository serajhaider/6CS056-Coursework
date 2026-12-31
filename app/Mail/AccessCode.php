<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;

class AccessCode extends Mailable
{
    public function __construct(public string $code, public string $purpose) {}

    public function build(): static
    {
        return $this->subject('Your FrameWalk email code')->text('email-code');
    }
}
