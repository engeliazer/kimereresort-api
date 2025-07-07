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
        Schema::create('hm_room_maintenances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('hm_rooms')->onDelete('cascade');
            $table->enum('status', ['maintenance', 'cleaning']);
            $table->date('session_date');
            $table->foreignId('stock_session_id')->constrained('stock_sessions')->onDelete('cascade');
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->timestamps();

            // Index for faster lookups
            $table->index(['room_id', 'session_date', 'stock_session_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_room_maintenances');
    }
}; 