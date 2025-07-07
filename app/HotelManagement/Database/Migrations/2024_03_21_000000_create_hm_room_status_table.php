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
        Schema::create('hm_room_status', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('hm_rooms')->onDelete('cascade');
            $table->date('session_date');
            $table->enum('status', ['available', 'booked', 'occupied', 'maintenance', 'cleaning']);
            $table->foreignId('stock_session_id')->constrained('stock_sessions')->onDelete('cascade');
            $table->timestamp('last_updated_at')->useCurrent();
            $table->foreignId('updated_by')->constrained('users')->onDelete('cascade');
            $table->text('comments')->nullable();
            $table->timestamps();

            // Composite unique key to ensure one status per room per session date per stock session
            $table->unique(['room_id', 'session_date', 'stock_session_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_room_status');
    }
}; 