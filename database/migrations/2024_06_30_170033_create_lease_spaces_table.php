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
        Schema::create('lease_spaces', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // e.g., Conference Room A, Hall B, Business Space 101
            $table->foreignId('lease_service_type_id')->constrained('lease_service_types');
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->decimal('rate', 10, 2); // Rate per day or per month
            $table->text('description')->nullable(); // Description of the space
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
        Schema::dropIfExists('lease_spaces');
    }
};
