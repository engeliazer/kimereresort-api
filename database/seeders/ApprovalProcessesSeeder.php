<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ApprovalProcessesSeeder extends Seeder
{
    /**
     * Seed the approval_processes table with default processes.
     */
    public function run(): void
    {
        // Assumes there is a system/admin user with ID = 1
        $systemUserId = 1;

        $processes = [
            [
                'process_key' => 'PRODUCT_PURCHASE',
                'name' => 'Product Purchase Approval',
            ],
            [
                'process_key' => 'PURCHASE_REQUEST',
                'name' => 'Purchase Request Approval',
            ],
            [
                'process_key' => 'SALE_DISCOUNT',
                'name' => 'Sale Discount Approval',
            ],
            [
                'process_key' => 'STOCK_COUNTING',
                'name' => 'Stock Counting Approval',
            ],
            [
                'process_key' => 'STOCK_REQUISITION',
                'name' => 'Stock Requisition Approval',
            ],
        ];

        foreach ($processes as $process) {
            DB::table('approval_processes')->updateOrInsert(
                ['process_key' => $process['process_key']],
                [
                    'name' => $process['name'],
                    'is_active' => true,
                    'created_by' => $systemUserId,
                    'updated_by' => $systemUserId,
                ]
            );
        }
    }
}

