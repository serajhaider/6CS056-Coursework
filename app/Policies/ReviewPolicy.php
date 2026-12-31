<?php

namespace App\Policies;

use App\Models\Review;
use App\Models\User;

class ReviewPolicy
{
    public function change(User $user, Review $review): bool
    {
        return $user->can('review', $review->booking);
    }

    public function moderate(User $user, Review $review): bool
    {
        return $user->isStudio() && $review->booking->package->photographer_id === $user->id;
    }
}
