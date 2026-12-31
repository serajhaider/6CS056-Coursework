<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['photo_walk_id', 'user_id'])]
class Registration extends Model
{
    public function walk(): BelongsTo
    {
        return $this->belongsTo(PhotoWalk::class, 'photo_walk_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
