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
        Schema::create('asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('batch_id')->constrained('asset_batches'); // Link to the specific asset instance
            $table->integer('depreciation_month'); // Month of the depreciation
            $table->integer('depreciation_year'); // Year of the depreciation
            $table->unique(['batch_id','depreciation_month','depreciation_year'],'batch_period_unique_index');
            $table->decimal('previous_value', 15, 2); // Value before depreciation
            $table->decimal('quantity', 15, 2); // Value before depreciation
            $table->decimal('previous_total_value', 15, 2); // Value before depreciation
            $table->decimal('current_value', 15, 2); // Value after depreciation
            $table->decimal('current_total_value', 15, 2); // Value after depreciation
            $table->decimal('applied_rate', 5, 2); // Depreciation rate applied
            $table->date('depreciation_date'); // Depreciation rate applied
            $table->enum('status',['APPLIED','PENDING','CANCELLED'])->default('PENDING'); // Depreciation rate applied
            $table->foreignId('store_id')->constrained('service_centers'); // User who applied the depreciation
            $table->foreignId('created_by')->constrained('users'); // User who applied the depreciation
            $table->foreignId('updated_by')->nullable()->constrained('users'); // User who updated the record
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asset_depreciations');
    }
};
