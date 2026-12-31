<?php

namespace App\Policies;

use App\Models\Photo;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class StudioPolicy
{
    public function manage(User $user, Model $record): bool
    {
        if (! $user->isStudio()) {
            return false;
        }
        if ($record instanceof Photo && $record->exists) {
            return $record->package->photographer_id === $user->id;
        }

        return ! $record->photographer_id || $record->photographer_id === $user->id;
    }
}
