<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function view(User $user, Booking $booking): bool
    {
        return $booking->user_id === $user->id || ($user->isStudio() && $booking->package->photographer_id === $user->id);
    }

    public function decide(User $user, Booking $booking, string $status): bool
    {
        return $status === 'cancelled' ? $booking->user_id === $user->id : ($user->isStudio() && $booking->package->photographer_id === $user->id);
    }

    public function review(User $user, Booking $booking): bool
    {
        return $user->id === $booking->user_id && $booking->status === 'completed';
    }
}
