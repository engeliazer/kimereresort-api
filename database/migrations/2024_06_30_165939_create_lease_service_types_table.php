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
        Schema::create('lease_service_types', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., Conference, Hall Renting, Business Space Lease
            $table->string('category')->default('Lease'); // e.g., Conference, Hall Renting, Business Space Lease
            $table->string('billing_type'); // e.g., per_day, per_month
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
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
        Schema::dropIfExists('lease_service_types');
    }
};
