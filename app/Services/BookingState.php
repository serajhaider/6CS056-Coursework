<?php

namespace App\Services;

use DateTimeInterface;

final class BookingState
{
    public static function allows(string $from, string $to, DateTimeInterface $start, DateTimeInterface $end, DateTimeInterface $now): bool
    {
        return match ($to) {
            'approved' => $from === 'pending' && $now < $start,
            'declined' => $from === 'pending',
            'completed' => $from === 'approved' && $now >= $end,
            'cancelled' => in_array($from, ['pending', 'approved'], true) && $now < $start,
            default => false,
        };
    }
}
