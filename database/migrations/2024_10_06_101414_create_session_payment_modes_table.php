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
        Schema::create('session_payment_modes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('session_id')->constrained('stock_sessions')->onDelete('cascade');
            $table->integer('mode_id');
            $table->string('reference_no')->nullable();
            $table->float('amount');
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
        Schema::dropIfExists('session_payment_modes');
    }
};
