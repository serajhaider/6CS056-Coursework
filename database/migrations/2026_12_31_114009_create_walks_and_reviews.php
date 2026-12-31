<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

        Schema::create('photo_walks', function (Blueprint $t) {
            $t->id();
            $t->foreignId('photographer_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('location_id')->constrained()->restrictOnDelete();
            $t->string('title');
            $t->text('description');
            $t->dateTime('start');
            $t->dateTime('end');
            $t->unsignedSmallInteger('capacity');
            $t->enum('status', ['draft', 'published', 'cancelled']);
            $t->index(['status', 'start', 'end']);
            $t->timestamps();
        });
        Schema::create('registrations', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('photo_walk_id')->constrained()->restrictOnDelete();
            $t->unique(['user_id', 'photo_walk_id']);
            $t->timestamps();
        });
        Schema::create('reviews', function (Blueprint $t) {
            $t->id();
            $t->foreignId('booking_id')->unique()->constrained()->restrictOnDelete();
            $t->unsignedTinyInteger('rating');
            $t->string('comment', 500);
            $t->boolean('published')->default(false);
            $t->timestamps();
        });

    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
        Schema::dropIfExists('registrations');
        Schema::dropIfExists('photo_walks');

    }
};
