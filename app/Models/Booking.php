<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'package_id', 'availability_slot_id', 'reference', 'token', 'name', 'phone', 'title', 'meeting', 'price', 'edits', 'start', 'end', 'note', 'status'])]
class Booking extends Model
{
    public function held(): bool
    {
        return in_array($this->status, ['pending', 'approved'], true);
    }

    protected function casts(): array
    {
        return ['start' => 'immutable_datetime', 'end' => 'immutable_datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(AvailabilitySlot::class, 'availability_slot_id');
    }

    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }
}
