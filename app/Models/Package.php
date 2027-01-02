<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

#[Fillable(['title', 'slug', 'description', 'price', 'duration', 'edits', 'active', 'featured', 'category_id', 'location_id'])]
class Package extends Model
{
    use HasFactory;

    public function reviews(): HasManyThrough
    {
        return $this->hasManyThrough(Review::class, Booking::class)->where('published', true);
    }

    public function coverUrl(): string
    {
        $cover = $this->photos->first();

        // The original demo catalogue uses the same shot for two different squares.
        if ($this->slug === 'patan-courtyards' && $cover?->path === 'images/heritage.webp') {
            return asset('images/framewalk/patan.webp');
        }

        return $cover?->url() ?? asset('images/tours.webp');
    }

    public function length(): string
    {
        return $this->duration % 60 === 0 ? ($this->duration / 60).' hr' : $this->duration.' min';
    }

    protected function casts(): array
    {
        return ['active' => 'boolean', 'featured' => 'boolean'];
    }

    public function photographer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'photographer_id');
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->orderByDesc('cover')->orderBy('position')->orderBy('id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(AvailabilitySlot::class);
    }
}
