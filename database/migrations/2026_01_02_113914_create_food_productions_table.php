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
        Schema::create('food_productions', function (Blueprint $table) {
            $table->id();
            $table->string('production_no', 30)->unique();
            $table->dateTime('production_date')->useCurrent();
            $table->foreignId('kitchen_store_id')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('produced_product_id')->constrained('products')->onDelete('cascade');
            $table->decimal('produced_qty', 18, 6)->default(0.000000);
            $table->enum('status', ['DRAFT', 'POSTED', 'VOID'])->default('DRAFT');
            $table->string('notes', 500)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('posted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('posted_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('voided_at')->nullable();
            $table->string('void_reason', 255)->nullable();
            $table->timestamps();

            $table->index('production_no');
            $table->index(['kitchen_store_id', 'production_date']);
            $table->index('status');
            $table->index('produced_product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('food_productions');
    }
};
