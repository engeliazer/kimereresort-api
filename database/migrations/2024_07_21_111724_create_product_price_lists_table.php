<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('product_price_lists', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('product_categories'); // Related booking
            $table->foreignId('product_id')->constrained('products'); // Related booking
            $table->foreignId('service_center_id')->constrained('service_centers')->onDelete('cascade');
            $table->unique(['category_id','product_id','service_center_id'],'unique_category_product_center_ids');
            $table->decimal('price', 10); // Price for the service
            $table->decimal('current_purchase_price', 10)->default(0); // Price for the service
            $table->decimal('current_quantity', 10)->default(0); // Price for the service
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
        Schema::dropIfExists('product_price_lists');
    }
};
