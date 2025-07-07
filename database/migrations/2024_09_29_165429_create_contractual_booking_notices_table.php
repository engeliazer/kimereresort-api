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
        Schema::create('contractual_booking_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contract_id')->constrained('contractual_booking_notices')->onDelete('cascade');
            $table->string('reference_no');
            $table->text('description');
            $table->date('notice_date');
            $table->integer('max_days');
            $table->date('start_date');
            $table->date('end_date');
            $table->enum('status', ['ACTIVE', 'EXPIRED', 'TERMINATED', 'SUSPENDED', 'CANCELLED', 'PENDING', 'VERIFIED']);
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
        Schema::dropIfExists('contractual_booking_notices');
    }
};
