<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;

class ApprovalStepsSeeder extends Seeder
{
    /**
     * Seed the approval_steps table with default steps per process.
     */
    public function run(): void
    {
        $now = Carbon::now();

        // Get existing processes keyed by process_key
        $processes = DB::table('approval_processes')
            ->pluck('id', 'process_key');

        if ($processes->isEmpty()) {
            return;
        }

        // Default workflows per process_key
        $definitions = [
            'PRODUCT_PURCHASE' => [
                [
                    'level_id'        => 1,
                    'level_key'       => 'VERIFIED',
                    'label'           => 'Verified',
                    'is_final'        => false,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
                [
                    'level_id'        => 2,
                    'level_key'       => 'APPROVED',
                    'label'           => 'Approved',
                    'is_final'        => true,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
            ],
            'PURCHASE_REQUEST' => [
                [
                    'level_id'        => 1,
                    'level_key'       => 'VERIFIED',
                    'label'           => 'Verified',
                    'is_final'        => false,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
                [
                    'level_id'        => 2,
                    'level_key'       => 'REVIEWED',
                    'label'           => 'Reviewed',
                    'is_final'        => false,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
                [
                    'level_id'        => 3,
                    'level_key'       => 'APPROVED',
                    'label'           => 'Approved',
                    'is_final'        => true,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
            ],
            'SALE_DISCOUNT' => [
                [
                    'level_id'        => 1,
                    'level_key'       => 'REVIEWED',
                    'label'           => 'Reviewed',
                    'is_final'        => false,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
                [
                    'level_id'        => 2,
                    'level_key'       => 'APPROVED',
                    'label'           => 'Approved',
                    'is_final'        => true,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
            ],
            'STOCK_COUNTING' => [
                [
                    'level_id'        => 1,
                    'level_key'       => 'VERIFIED',
                    'label'           => 'Count Verified',
                    'is_final'        => false,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
                [
                    'level_id'        => 2,
                    'level_key'       => 'PROCESSED',
                    'label'           => 'Stock Adjusted',
                    'is_final'        => true,
                    'can_reject'      => false,
                    'can_send_back'   => false,
                ],
            ],
            'STOCK_REQUISITION' => [
                [
                    'level_id'        => 1,
                    'level_key'       => 'VERIFIED',
                    'label'           => 'Verified',
                    'is_final'        => false,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
                [
                    'level_id'        => 2,
                    'level_key'       => 'APPROVED',
                    'label'           => 'Approved',
                    'is_final'        => true,
                    'can_reject'      => true,
                    'can_send_back'   => true,
                ],
            ],
        ];

        foreach ($definitions as $processKey => $steps) {
            $processId = $processes->get($processKey);
            if (!$processId) {
                continue;
            }

            foreach ($steps as $step) {
                DB::table('approval_steps')->updateOrInsert(
                    [
                        'process_id' => $processId,
                        'level_id'   => $step['level_id'],
                    ],
                    [
                        'level_key'       => $step['level_key'],
                        'label'           => $step['label'],
                        'is_final'        => $step['is_final'],
                        'required_role_id'=> null,          // fill in later if needed
                        'can_reject'      => $step['can_reject'],
                        'can_send_back'   => $step['can_send_back'],
                        'is_active'       => true,
                        'updated_at'      => $now,
                        'created_at'      => $now,
                    ]
                );
            }
        }
    }
}

