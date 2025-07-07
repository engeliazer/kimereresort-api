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
        Schema::create('hm_housekeeping_materials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('session_id');
            $table->unsignedBigInteger('assignment_id');
            $table->unsignedBigInteger('product_id');
            $table->integer('quantity');
            $table->enum('status', ['confirmed', 'used', 'returned'])->default('confirmed');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            // Foreign key constraints
            $table->foreign('session_id')->references('id')->on('stock_sessions')->onDelete('cascade');
            $table->foreign('assignment_id')->references('id')->on('hm_house_keeping')->onDelete('cascade');
            $table->foreign('product_id')->references('id')->on('products')->onDelete('cascade');
            $table->foreign('created_by')->references('id')->on('users')->onDelete('cascade');
            $table->foreign('updated_by')->references('id')->on('users')->onDelete('set null');

            // Unique constraint for assignment_id, product_id, and session_id
            $table->unique(['assignment_id', 'product_id', 'session_id'], 'unique_assignment_product_session');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_housekeeping_materials');
    }
}; 