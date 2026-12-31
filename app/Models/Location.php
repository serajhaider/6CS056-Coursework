<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'city', 'address', 'instructions', 'latitude', 'longitude', 'place_id'])]
class Location extends Model
{
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }

    public function walks(): HasMany
    {
        return $this->hasMany(PhotoWalk::class);
    }
}
