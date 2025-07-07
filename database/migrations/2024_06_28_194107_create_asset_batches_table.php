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
        Schema::create('asset_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('asset_id')->constrained('assets'); // Link to asset definition
            $table->decimal('value', 15, 2); // Purchase value of the asset
            $table->date('purchase_date'); // Purchase date of the asset
            $table->decimal('current_value',15)->default(0); // Purchase date of the asset
            $table->decimal('quantity')->default(0); // Quantity of the asset instance
            $table->string('batch_reference')->unique(); // Unique reference number for each asset instance
            $table->foreignId('store_id')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('location')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('vendor_id')->constrained('vendors')->onDelete('cascade');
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
        Schema::dropIfExists('asset_batches');
    }
};
