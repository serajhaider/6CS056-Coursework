<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Package;
use Tests\TestCase;

class DiscoveryTest extends TestCase
{
    public function test_seed_can_be_repeated_and_home_links_to_the_featured_package(): void
    {
        $this->freezeTime();
        $this->seed();
        $this->seed();
        $this->assertDatabaseCount('packages', 7);
        $this->assertDatabaseCount('availability_slots', 28);
        $this->get('/')->assertOk()->assertSee('Kathmandu Heritage Walk');
        $this->get('/shoots/kathmandu-heritage-walk')->assertOk()->assertSee('NPR 8,000')->assertSee('20 edits');
    }

    public function test_filters_sort_and_paginate_active_shoots(): void
    {
        $this->travelTo('2027-01-04 00:00:00');
        $this->seed();
        $id = Category::whereName('Famous destinations')->firstOrFail()->id;
        $this->getJson("/explore?q=Kathmandu&category=$id&sort=low&date=2027-01-05")->assertOk()->assertJsonPath('total', 2)->assertSeeInOrder(['Boudha Morning', 'Kathmandu Heritage Walk']);
        $this->getJson('/explore?budget=3000')->assertJsonPath('total', 0);
        $this->getJson('/explore?page=2')->assertSee('Hillside Portraits');
        $this->getJson('/explore?sort=price%20desc')->assertUnprocessable();
    }

    public function test_hidden_shoot_is_unavailable(): void
    {
        $p = Package::factory()->create(['active' => false]);
        $this->get(route('package', $p->slug))->assertNotFound();
    }
}
