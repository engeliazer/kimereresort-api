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
        Schema::create('hm_booking_modifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('hm_bookings')->onDelete('cascade');
            $table->json('booking_detail_ids');
            $table->enum('modification_type', ['room_change', 'checkin_cancellation', 'late_checkout', 'discounted_booking']);
            $table->foreignId('old_room_id')->nullable()->constrained('hm_rooms');
            $table->foreignId('new_room_id')->nullable()->constrained('hm_rooms');
            $table->decimal('old_rate', 10, 2)->nullable();
            $table->decimal('new_rate', 10, 2)->nullable();
            $table->decimal('base_rate', 10, 2)->nullable();
            $table->decimal('price_difference', 10, 2)->nullable();
            $table->decimal('rate_difference', 10, 2)->nullable();
            $table->decimal('discount_rate', 5, 2)->nullable();
            $table->foreignId('requested_by')->constrained('users');
            $table->timestamp('requested_at');
            $table->enum('status', ['requested', 'verified', 'approved', 'rejected'])->default('requested');
            $table->text('comments')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_booking_modifications');
    }
}; 