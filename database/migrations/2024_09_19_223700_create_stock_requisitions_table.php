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
        Schema::create('stock_requisitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('from_store_id')->constrained('service_centers')->onDelete('cascade');
            $table->foreignId('to_store_id')->constrained('service_centers')->onDelete('cascade');
            $table->string('reference_no');
            $table->float('amount');
            $table->text('description');
            $table->enum('status', ['INITIATED','VERIFIED','APPROVED','CANCELLED','REJECTED'])->default('INITIATED');
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->integer('updated_by')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_requisitions');
    }
};
