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
        Schema::create('lease_services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lease_id')->constrained('leases'); // Related booking
            $table->foreignId('product_id')->constrained('products'); // Related booking
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->string('description'); // e.g., Catering, Audio Equipment
            $table->decimal('quantity', 10, 2); // Price for the service
            $table->decimal('price', 10, 2); // Price for the service
            $table->decimal('amount', 10, 2); // Price for the service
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
        Schema::dropIfExists('lease_booking_services');
    }
};
