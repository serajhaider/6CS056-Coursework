<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['package_id', 'start', 'end', 'status'])]
class AvailabilitySlot extends Model
{
    public function local(): string
    {
        return $this->start->setTimezone('Asia/Kathmandu')->format('D, j M Y · g:i a');
    }

    protected function casts(): array
    {
        return ['start' => 'immutable_datetime', 'end' => 'immutable_datetime'];
    }

    public function photographer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photographer_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'availability_slot_id');
    }
}
