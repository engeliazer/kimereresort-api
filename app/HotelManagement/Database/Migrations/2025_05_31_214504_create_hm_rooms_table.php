<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hm_rooms', function (Blueprint $table) {
            $table->id();
            $table->string('room_number')->unique();
            $table->foreignId('room_type_id')->constrained('hm_room_types');
            $table->integer('floor');
            $table->enum('status', ['available', 'occupied', 'maintenance', 'cleaning'])->default('available');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        // Create pivot table for room amenities
        Schema::create('hm_room_amenities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('hm_rooms')->onDelete('cascade');
            $table->foreignId('amenity_id')->constrained('hm_amenities')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_room_amenities');
        Schema::dropIfExists('hm_rooms');
    }
};
