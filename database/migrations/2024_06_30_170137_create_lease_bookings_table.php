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
        Schema::create('lease_bookings', function (Blueprint $table) {
            $table->id();
            $table->string('reference', 15); // Total price for the booking
            $table->foreignId('lease_space_id')->constrained('lease_spaces'); // Space being booked
            $table->foreignId('customer_id')->constrained('customers'); // Customer making the booking
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->date('start_date'); // Booking start date
            $table->date('end_date'); // Booking end date
            $table->decimal('quantity', 15, 2); // Total price for the booking
            $table->decimal('rate', 15, 2); // Total price for the booking
            $table->decimal('total_price', 15, 2); // Total price for the booking
            $table->text('notes')->nullable(); // Additional notes
            $table->enum('status',['active','cancelled','completed'])->default('active');
            $table->foreignId('created_by')->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lease_bookings');
    }
};
