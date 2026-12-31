<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class PackageFactory extends Factory
{
    public function definition(): array
    {
        $title = fake()->unique()->sentence(3);

        return ['title' => $title, 'slug' => Str::slug($title), 'description' => fake()->sentence(), 'price' => 5000, 'duration' => 60, 'edits' => 10,
            'photographer_id' => fn () => User::whereRole('photographer_admin')->firstOr(fn () => User::factory()->create(['role' => 'photographer_admin']))->id,
            'category_id' => fn () => Category::firstOrCreate(['name' => 'Portraits'])->id,
            'location_id' => fn () => Location::firstOrCreate(['name' => 'Ason'], ['city' => 'Kathmandu', 'address' => 'Ason Chowk', 'instructions' => 'Meet at the market', 'latitude' => 27.708, 'longitude' => 85.312])->id];
    }
}
