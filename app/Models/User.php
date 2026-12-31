<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public static function passwordRules(bool $studio = false): array
    {
        return [
            'required', 'string', $studio ? 'min:12' : 'min:10', 'max:72',
            static function (string $attribute, mixed $value, \Closure $fail): void {
                if (is_string($value) && config('hashing.driver') === 'bcrypt' && strlen($value) > 72) {
                    $fail('The password must fit in 72 bytes. Some characters use multiple bytes.');
                }
            },
        ];
    }

    public function isStudio(): bool
    {
        return $this->role === 'photographer_admin';
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = strtolower(trim($value));
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function packages(): HasMany
    {
        return $this->hasMany(Package::class, 'photographer_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(AvailabilitySlot::class, 'photographer_id');
    }

    public function favourites(): BelongsToMany
    {
        return $this->belongsToMany(Package::class, 'favourites')->withTimestamps();
    }

    public function savedLocations(): BelongsToMany
    {
        return $this->belongsToMany(Location::class, 'saved_locations')->withTimestamps();
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(Registration::class);
    }

    public function challenges(): HasMany
    {
        return $this->hasMany(EmailChallenge::class);
    }
}
