<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sms_logs', function (Blueprint $table) {
            $table->id();
            $table->string('recipient', 32);
            $table->string('recipient_name')->nullable();
            $table->text('message');
            $table->string('status', 20);
            $table->string('category', 20)->nullable();
            $table->string('batch_name')->nullable();
            $table->string('provider', 50)->default('mastercodes');
            $table->string('process_name')->nullable();
            $table->string('sender')->nullable();
            $table->string('external_id')->nullable();
            $table->string('request_id', 64)->nullable();
            $table->text('api_response_raw')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('message_length')->default(0);
            $table->unsignedInteger('sms_count')->default(1);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->index('category');
            $table->index('batch_name');
            $table->index('status');
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_logs');
    }
};
