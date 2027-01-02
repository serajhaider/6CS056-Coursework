<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'city', 'address', 'instructions', 'latitude', 'longitude', 'place_id'])]
class Location extends Model
{
    /** One preview per place, plus the full count of public packages. */
    public function scopeWithShootPreview(Builder $query): Builder
    {
        return $query->withCount(['packages' => fn ($q) => $q->whereActive(true)])
            ->with(['packages' => fn ($q) => $q->whereActive(true)
                ->with('photos')->orderByDesc('featured')->orderBy('id')->limit(1)]);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function walks(): HasMany
    {
        return $this->hasMany(PhotoWalk::class);
    }
}
