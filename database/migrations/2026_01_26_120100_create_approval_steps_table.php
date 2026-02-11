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
        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();

            $table->foreignId('process_id')
                ->constrained('approval_processes')
                ->onDelete('cascade');

            // 1..N within a process
            $table->unsignedInteger('level_id');

            // e.g., VERIFIED, REVIEWED, APPROVED, PROCESSED
            // Restrict to known values to avoid unexpected keys
            $table->enum('level_key', [
                'VERIFIED',
                'REVIEWED',
                'APPROVED',
                'PROCESSED',
            ]);

            // Client-facing label
            $table->string('label');

            $table->boolean('is_final')->default(false);

            // Role that is required to act on this step
            $table->unsignedBigInteger('required_role_id')->nullable();
            $table->foreign('required_role_id')
                ->references('id')
                ->on('roles')
                ->onDelete('set null');

            $table->boolean('can_reject')->default(false);
            $table->boolean('can_send_back')->default(false);
            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->index(['process_id', 'level_id']);
            $table->index('level_key');
            $table->index('is_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_steps');
    }
};

