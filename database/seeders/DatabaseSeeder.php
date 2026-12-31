<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $owner = User::whereRole('photographer_admin')->lockForUpdate()->first();
            if (! $owner) {
                $owner = new User(['name' => 'FrameWalk Studio', 'email' => Str::uuid().'@example.invalid', 'password' => Str::random(64)]);
                $owner->role = 'photographer_admin';
                $owner->save();
            }
            foreach (['Wedding', 'Travel & tours', 'Famous destinations', 'Portraits'] as $style) {
                $categories[] = Category::firstOrCreate(['name' => $style]);
            }
            foreach ([
                ['Kathmandu Durbar Square', 'Kathmandu', 'Basantapur Square', 27.7041, 85.3076, 'Meet outside the square by the ticket counter.'],
                ['Boudhanath Stupa', 'Kathmandu', 'Boudha Road', 27.7215, 85.362, 'Meet outside the main gate, away from the prayer path.'],
                ['Ason', 'Kathmandu', 'Ason Chowk', 27.7082, 85.3127, 'Meet at the edge of the market square.'],
                ['Kathmandu Valley', 'Kathmandu', 'Garden of Dreams, Tridevi Marg', 27.7125, 85.3145, 'Meet at the street entrance. Arrange venue permission in advance.'],
                ['Annapurna Foothills', 'Pokhara', 'Sarangkot viewpoint', 28.2436, 83.9486, 'Meet at the viewpoint entrance before the walk.'],
                ['Pashupatinath', 'Kathmandu', 'Pashupati Road', 27.7105, 85.3488, 'Meet outside the complex. No photography inside the temple or of funeral rites.'],
                ['Patan Durbar Square', 'Lalitpur', 'Mangal Bazaar', 27.6727, 85.325, 'Meet outside the museum entrance.'],
            ] as [$name,$city,$address,$latitude,$longitude,$instructions]) {
                $locations[] = Location::firstOrCreate(['name' => $name], compact('city', 'address', 'latitude', 'longitude', 'instructions'));
            }
            foreach ([
                ['Kathmandu Heritage Walk', 2, 0, 8000, 120, 20, 'heritage', 'Walk the old courtyards at first light. We’ll take relaxed portraits against red brick, carved wood and the rooftops of Durbar Square.'],
                ['Boudha Morning', 2, 1, 5000, 60, 10, 'boudha', 'Start your day among the prayer flags with quiet portraits along the outer lanes of Boudha.'],
                ['Old Town Portrait', 3, 2, 4000, 60, 12, 'portrait', 'A relaxed portrait walk through the shopfronts, brick lanes and market squares of Ason.'],
                ['Kathmandu Wedding Story', 0, 3, 30000, 360, 90, 'wedding', 'From getting ready to the last family portrait, capture the small moments of your wedding day.'],
                ['Annapurna Journey', 1, 4, 18000, 240, 30, 'tours', 'Follow a ridge trail for portraits framed by the Annapurna range.'],
                ['Patan Courtyards', 2, 6, 6500, 90, 15, 'heritage', 'Trace the edges of the palace square in the late afternoon.'],
                ['Hillside Portraits', 3, 4, 7500, 90, 16, 'portrait', 'An unhurried portrait session above Pokhara.'],
            ] as [$title,$style,$place,$price,$duration,$edits,$image,$description]) {
                $p = $owner->packages()->firstOrCreate(['slug' => Str::slug($title)], compact('title', 'price', 'duration', 'edits', 'description') + ['location_id' => $locations[$place]->id, 'category_id' => $categories[$style]->id, 'featured' => $place === 0]);
                if ($p->wasRecentlyCreated) {
                    $p->photos()->create(['path' => "images/$image.webp", 'alt' => $title.' · illustrative photograph', 'cover' => true]);
                }
            }
            foreach (range(1, 14) as $day) {
                foreach ([7, 14] as $hour) {
                    $start = now('Asia/Kathmandu')->addDays($day)->setTime($hour, 0)->utc();
                    $end = $start->copy()->addHours($hour === 7 ? 6 : 2);
                    if (! $owner->slots()->where('start', '<', $end)->where('end', '>', $start)->exists()) {
                        $owner->slots()->create(compact('start', 'end') + ['status' => $day % 4 === 0 ? 'blocked' : 'open']);
                    }
                }
            }
        });
    }
}
