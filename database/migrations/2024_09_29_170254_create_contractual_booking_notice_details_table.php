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
        Schema::create('contractual_booking_notice_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained('contractual_accommodations')->onDelete('cascade');
            $table->foreignId('customer_id')->constrained('customers')->onDelete('cascade');
            $table->integer('days');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['ACTIVE', 'TERMINATED']);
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
        Schema::dropIfExists('contractual_booking_notice_details');
    }
};
