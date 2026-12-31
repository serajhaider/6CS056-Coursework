<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

        Schema::table('users', function (Blueprint $t) {
            $t->enum('role', ['customer', 'photographer_admin'])->default('customer')->index();
            $t->string('phone', 25)->nullable();
            $t->string('google_id')->nullable()->unique();
        });
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->timestamps();
        });
        Schema::create('locations', function (Blueprint $t) {
            $t->id();
            $t->string('name')->unique();
            $t->string('city')->index();
            $t->string('address');
            $t->text('instructions');
            $t->decimal('latitude', 10, 7);
            $t->decimal('longitude', 10, 7);
            $t->string('place_id')->nullable();
            $t->timestamps();
        });
        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->foreignId('photographer_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->foreignId('location_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('description');
            $t->unsignedInteger('price');
            $t->unsignedSmallInteger('duration');
            $t->unsignedSmallInteger('edits');
            $t->boolean('featured')->default(false);
            $t->boolean('active')->default(true);
            $t->index(['active', 'price']);
            $t->timestamps();
        });
        Schema::create('photos', function (Blueprint $t) {
            $t->id();
            $t->foreignId('package_id')->constrained()->restrictOnDelete();
            $t->string('path');
            $t->string('alt');
            $t->unsignedSmallInteger('position')->default(0);
            $t->boolean('cover')->default(false);
            $t->timestamps();
        });
        foreach (['favourites' => 'package_id', 'saved_locations' => 'location_id'] as $table => $key) {
            Schema::create($table, function (Blueprint $t) use ($key) {
                $t->id();
                $t->foreignId('user_id')->constrained()->cascadeOnDelete();
                $t->foreignId($key)->constrained()->cascadeOnDelete();
                $t->unique(['user_id', $key]);
                $t->timestamps();
            });
        }
        Schema::create('email_challenges', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('purpose', 16);
            $t->string('digest');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->dateTime('expires_at');
            $t->dateTime('consumed_at')->nullable();
            $t->index(['user_id', 'purpose', 'consumed_at']);
            $t->timestamps();
        });
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE locations ADD CONSTRAINT coordinates CHECK(latitude BETWEEN -90 AND 90 AND longitude BETWEEN -180 AND 180)');
            DB::statement("CREATE UNIQUE INDEX single_owner ON users ((CASE WHEN role = 'photographer_admin' THEN 1 ELSE NULL END))");
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('email_challenges');
        Schema::dropIfExists('saved_locations');
        Schema::dropIfExists('favourites');
        Schema::dropIfExists('photos');
        Schema::dropIfExists('packages');
        Schema::dropIfExists('locations');
        Schema::dropIfExists('categories');

        if (DB::getDriverName() === 'mysql') {
            DB::statement('DROP INDEX single_owner ON users');
        }
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'phone', 'google_id']);
        });
    }
};
