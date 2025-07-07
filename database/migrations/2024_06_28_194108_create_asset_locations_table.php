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
        Schema::create('asset_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_batch_id')->constrained('asset_batches')->onDelete('cascade'); // Link to the specific asset instance
            $table->foreignId('service_center_id')->constrained('service_centers')->onDelete('cascade'); // Location of the asset
            $table->foreignId('from_service_center_id')->constrained('service_centers')->onDelete('cascade'); // Location of the asset
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade'); // Location of the asset
            $table->decimal('quantity')->default(0); // Location of the asset
            $table->date('movement_date'); // Date of the movement
            $table->text('reason')->nullable(); // Reason for the movement
            $table->string('reference')->nullable(); // Reason for the movement
            $table->decimal('asset_in',15); // Reason for the movement
            $table->decimal('asset_out',15); // Reason for the movement
            $table->enum('assignment_type',['DEPARTMENT','INDIVIDUAL'])->default('DEPARTMENT'); // Reason for the movement
            $table->foreignId('user_id')->nullable()->constrained('users');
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
        Schema::dropIfExists('asset_locations');
    }
};
