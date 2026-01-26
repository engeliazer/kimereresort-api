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
        Schema::table('food_types', function (Blueprint $table) {
            $table->enum('approval_status', ['APPROVED', 'REJECTED', 'VERIFIED', 'REVIEWED', 'RETURNED', 'PENDING'])
                ->default('PENDING')
                ->after('is_active');
            $table->integer('approval_stage')->default(0)->after('approval_status');
            
            $table->index('approval_status');
            $table->index('approval_stage');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('food_types', function (Blueprint $table) {
            $table->dropIndex(['approval_status']);
            $table->dropIndex(['approval_stage']);
            $table->dropColumn(['approval_status', 'approval_stage']);
        });
    }
};

