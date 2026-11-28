<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('booking_sms_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('lease_booking_id');
            $table->unsignedBigInteger('room_booking_detail_id')->nullable();
            $table->string('sms_type', 20);
            $table->string('recipient', 32)->nullable();
            $table->string('recipient_name')->nullable();
            $table->text('message')->nullable();
            $table->string('status', 20);
            $table->text('error_message')->nullable();
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index(['lease_booking_id', 'sms_type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('booking_sms_logs');
    }
};
