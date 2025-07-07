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
        Schema::create('leases', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_space_id')->constrained('lease_spaces'); // Space being leased
            $table->foreignId('customer_id')->constrained('customers'); // Customer leasing the space
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('booking_id')->constrained('lease_bookings')->onDelete('cascade');
            $table->date('start_date'); // Lease start date
            $table->date('end_date')->nullable(); // Lease end date (nullable for ongoing leases)
            $table->unique(['lease_space_id', 'start_date', 'end_date']);
            $table->decimal('rate', 10, 2); // Lease rate (per_day or per_month)
            $table->decimal('quantity', 10, 2); // Lease rate (per_day or per_month)
            $table->decimal('total_amount_due', 15, 2); // Total amount due
            $table->text('notes')->nullable(); // Additional notes
            $table->enum('status',['ACTIVE','CANCELLED','PENDING CANCELLATION'])->default('ACTIVE')->nullable(); // Additional notes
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
        Schema::dropIfExists('leases');
    }
};
