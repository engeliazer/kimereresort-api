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
        Schema::create('hm_booking_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('booking_id')->constrained('hm_bookings')->onDelete('cascade');
            $table->date('booking_date');
            $table->enum('status', ['booked', 'confirmed', 'checked_in', 'checked_out', 'no_show', 'cancelled'])->default('booked');
            $table->decimal('rate', 10, 2)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            // Add unique constraint to prevent double booking
            $table->unique(['booking_id', 'booking_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_booking_details');
    }
};
