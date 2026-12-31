<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {

        Schema::create('availability_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('photographer_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('package_id')->nullable()->constrained()->restrictOnDelete();
            $t->dateTime('start');
            $t->dateTime('end');
            $t->enum('status', ['open', 'blocked']);
            $t->unique(['photographer_id', 'start']);
            $t->timestamps();
        });
        Schema::create('bookings', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->foreignId('package_id')->constrained()->restrictOnDelete();
            $t->foreignId('availability_slot_id')->constrained()->restrictOnDelete();
            $t->uuid('token')->unique();
            $t->string('reference')->unique();
            $t->string('name');
            $t->string('phone', 25);
            $t->string('title');
            $t->text('meeting');
            $t->unsignedInteger('price');
            $t->unsignedSmallInteger('edits');
            $t->dateTime('start');
            $t->dateTime('end');
            $t->text('note')->nullable();
            $t->enum('status', ['pending', 'approved', 'declined', 'cancelled', 'completed'])->default('pending');
            foreach (['approved', 'declined', 'cancelled', 'completed'] as $action) {
                $t->dateTime($action.'_at')->nullable();
            }
            $t->index(['user_id', 'start']);
            $t->index(['status', 'start', 'end']);
            $t->timestamps();
        });
        if (DB::getDriverName() === 'mysql') {
            foreach (['availability_slots', 'bookings'] as $table) {
                DB::statement("ALTER TABLE $table ADD CHECK (`end` > `start`)");
            }
        }

    }

    public function down(): void
    {
        Schema::dropIfExists('bookings');
        Schema::dropIfExists('availability_slots');

    }
};
