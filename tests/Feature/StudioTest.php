<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Location;
use App\Models\Package;
use App\Models\Photo;
use App\Models\User;
use App\Services\StudioRecords;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudioTest extends TestCase
{
    public function test_only_the_owner_can_use_the_studio(): void
    {
        $this->get('/studio')->assertRedirectToRoute('login');
        $this->actingAs(User::factory()->create())->postJson('/studio/categories/records', ['name' => 'Private'])->assertForbidden();
        $this->assertDatabaseCount('categories', 0);
    }

    public function test_studio_views_render_for_seeded_records(): void
    {
        $this->seed();
        User::sole()->markEmailAsVerified();
        $this->actingAs(User::sole())->get('/studio')->assertOk();
        foreach (['packages', 'categories', 'locations', 'photos', 'slots', 'walks'] as $section) {
            $path = "/studio/$section/records";
            $this->get($path)->assertOk();
            $this->get("$path/create")->assertOk();
            if ($section !== 'walks') {
                $id = StudioRecords::SECTIONS[$section]::firstOrFail()->id;
                $this->get("$path/$id")->assertOk();
                $this->get("$path/$id/edit")->assertOk();
            }
        }
    }

    public function test_category_and_package_crud_change_the_public_catalogue(): void
    {
        $this->seed();
        User::sole()->markEmailAsVerified();
        $this->actingAs(User::sole());
        $this->post('/studio/categories/records', ['name' => 'Family'])->assertRedirect();
        $c = Category::whereName('Family')->sole();
        $this->put("/studio/categories/records/$c->id", ['name' => 'Families'])->assertRedirect();
        $this->assertSame('Families', $c->fresh()->name);
        $data = ['title' => 'Family memories', 'location_id' => Location::first()->id, 'category_id' => $c->id, 'price' => 9500, 'description' => 'Your day', 'edits' => 15, 'duration' => 60, 'featured' => 0, 'active' => 1];
        $this->post('/studio/packages/records', $data)->assertRedirect();
        $p = Package::whereTitle('Family memories')->sole();
        $this->get(route('package', $p->slug))->assertOk()->assertSee('NPR 9,500');
        $this->delete("/studio/categories/records/$c->id")->assertSessionHasErrors('record');
        $data['price'] = 7000;
        $this->put("/studio/packages/records/$p->id", $data)->assertRedirect();
        $this->get(route('package', $p->slug))->assertSee('NPR 7,000');
        $this->delete("/studio/packages/records/$p->id")->assertRedirect();
        $this->delete("/studio/categories/records/$c->id")->assertRedirect();
        $this->assertModelMissing($p);
        $this->assertModelMissing($c);
    }

    public function test_portfolio_rejects_disguised_upload_and_removes_files(): void
    {
        Storage::fake('local');
        $p = Package::factory()->create();
        $this->actingAs($p->photographer);
        $data = ['package_id' => $p->id, 'alt' => 'Mountains', 'position' => 1, 'cover' => 1];
        $this->post('/studio/photos/records', $data + ['image' => UploadedFile::fake()->create('bad.php', 20)])->assertSessionHasErrors('image');
        $this->post('/studio/photos/records', $data + ['image' => UploadedFile::fake()->image('sample.png', 200, 200)])->assertSessionHasNoErrors();
        $photo = Photo::sole();
        Storage::disk('local')->assertExists($photo->path);
        $this->get($photo->url())->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->put("/studio/photos/records/$photo->id", $data + ['image' => UploadedFile::fake()->image('new.jpg', 200, 200)])->assertSessionHasNoErrors();
        Storage::disk('local')->assertMissing($photo->path);
        $new = $photo->fresh();
        $this->delete("/studio/photos/records/$photo->id")->assertRedirect();
        Storage::disk('local')->assertMissing($new->path);
    }

    public function test_adjacent_slots_are_valid_and_overlap_is_rejected(): void
    {
        $this->travelTo('2027-01-01');
        $this->actingAs(User::factory()->create(['role' => 'photographer_admin']));
        foreach ([['07', '09'], ['09', '11']] as [$a,$b]) {
            $this->post('/studio/slots/records', ['start' => "2027-01-02T$a:00", 'end' => "2027-01-02T$b:00", 'package_id' => null, 'status' => 'open'])->assertSessionHasNoErrors();
        }
        $this->post('/studio/slots/records', ['start' => '2027-01-02T08:30', 'end' => '2027-01-02T10:00', 'package_id' => null, 'status' => 'open'])->assertSessionHasErrors('start');
        $this->assertDatabaseCount('availability_slots', 2);
    }
}
