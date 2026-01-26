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
        Schema::table('food_bom', function (Blueprint $table) {
            $table->foreignId('food_type_id')
                ->nullable()
                ->after('product_id')
                ->constrained('food_types')
                ->onDelete('cascade');

            $table->index('food_type_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('food_bom', function (Blueprint $table) {
            $table->dropForeign(['food_type_id']);
            $table->dropColumn('food_type_id');
        });
    }
};


