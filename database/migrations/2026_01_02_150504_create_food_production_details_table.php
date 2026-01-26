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
        Schema::create('food_production_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('food_production_id')->constrained('food_productions')->onDelete('cascade');
            $table->foreignId('raw_product_id')->constrained('products')->onDelete('cascade');
            $table->decimal('raw_qty_used', 18, 6)->default(0.000000);
            $table->string('uom', 30)->nullable();
            $table->string('line_notes', 255)->nullable();
            $table->timestamps();

            $table->index('food_production_id');
            $table->index('raw_product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_production_details');
    }
};

