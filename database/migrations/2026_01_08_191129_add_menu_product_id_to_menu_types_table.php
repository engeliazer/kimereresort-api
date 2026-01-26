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
        Schema::table('menu_types', function (Blueprint $table) {
            $table->foreignId('menu_product_id')->nullable()->after('store_id')->constrained('products')->onDelete('set null');
            $table->index('menu_product_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('menu_types', function (Blueprint $table) {
            $table->dropForeign(['menu_product_id']);
            $table->dropIndex(['menu_product_id']);
            $table->dropColumn('menu_product_id');
        });
    }
};
