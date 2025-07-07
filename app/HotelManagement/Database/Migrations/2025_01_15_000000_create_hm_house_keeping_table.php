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
        Schema::create('hm_house_keeping', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained('hm_rooms')->onDelete('cascade');
            $table->foreignId('session_id')->constrained('stock_sessions')->onDelete('cascade');
            $table->foreignId('assignee')->constrained('users')->onDelete('cascade');
            $table->enum('status', ['in progress', 'do not disturb', 'completed'])->default('in progress');
            $table->json('materials')->nullable(); // For storing materials array [1,3,6]
            $table->foreignId('created_by')->constrained('users')->onDelete('cascade');
            $table->foreignId('updated_by')->nullable()->constrained('users')->onDelete('cascade');
            $table->timestamps();
            $table->softDeletes();

            // Index for faster lookups
            $table->index(['room_id', 'session_id']);
            $table->index(['assignee', 'session_id']);
            $table->index(['status', 'session_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hm_house_keeping');
    }
}; 