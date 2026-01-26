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
        Schema::create('food_bom', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->foreignId('component_product_id')->constrained('products')->onDelete('cascade');
            $table->decimal('component_qty', 18, 6)->default(0.000000);
            $table->string('uom', 30)->nullable();
            $table->foreignId('store_id')->nullable()->constrained('service_centers')->onDelete('cascade');
            $table->boolean('is_active')->default(true);
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamps();

            $table->index('product_id');
            $table->index('component_product_id');
            $table->index('store_id');
            $table->index(['is_active', 'effective_from', 'effective_to']);
            // Prevent duplicate active BOM lines for same product+component+store combination
            $table->unique(['product_id', 'component_product_id', 'store_id'], 'uk_food_bom_product_component_store');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_bom');
    }
};

