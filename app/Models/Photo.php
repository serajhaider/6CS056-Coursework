<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['package_id', 'path', 'alt', 'position', 'cover'])]
class Photo extends Model
{
    public function url(): string
    {
        return str_starts_with($this->path, 'images/') ? asset($this->path) : route('photo', $this);
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }
}
