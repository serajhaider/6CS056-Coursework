<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Category extends Model
{
    public function label(): string
    {
        return match ($this->name) {
            'Travel & tours' => 'Tours','Famous destinations' => 'Heritage',default => $this->name
        };
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }
}
