<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // NOTE: This assumes MySQL / MariaDB. Adjust if you use a different driver.
        DB::statement("
            ALTER TABLE approval_processes
            MODIFY COLUMN process_key ENUM(
                'PRODUCT_PURCHASE',
                'PURCHASE_REQUEST',
                'SALE_DISCOUNT',
                'STOCK_COUNTING',
                'STOCK_REQUISITION'
            ) NOT NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Revert back to a plain VARCHAR column if needed
        DB::statement("
            ALTER TABLE approval_processes
            MODIFY COLUMN process_key VARCHAR(255) NOT NULL
        ");
    }
};

