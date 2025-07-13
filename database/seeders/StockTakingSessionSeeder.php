<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class StockTakingSessionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if we have service centers and users
        $serviceCenters = DB::table('service_centers')->pluck('id')->toArray();
        $users = DB::table('users')->pluck('id')->toArray();

        if (empty($serviceCenters) || empty($users)) {
            $this->command->info('No service centers or users found. Skipping stock taking sessions seeding.');
            return;
        }

        $sessions = [
            [
                'store_id' => $serviceCenters[0] ?? 1,
                'reference_no' => 'STK-2024-01-001',
                'stock_date' => '2024-01-15',
                'status' => 'Open',
                'description' => 'Monthly inventory count',
                'start_date' => '2024-01-15',
                'end_date' => '2024-01-20',
                'created_by' => $users[0] ?? 1,
                'updated_by' => $users[0] ?? 1,
                'created_at' => now(),
                'updated_at' => now()
            ],
            [
                'store_id' => $serviceCenters[0] ?? 1,
                'reference_no' => 'STK-2024-01-002',
                'stock_date' => '2024-01-14',
                'status' => 'Closed',
                'description' => 'Quarterly stock audit',
                'start_date' => '2024-01-14',
                'end_date' => '2024-01-16',
                'created_by' => $users[0] ?? 1,
                'closed_by' => $users[0] ?? 1,
                'updated_by' => $users[0] ?? 1,
                'created_at' => now()->subDays(1),
                'updated_at' => now()->subDays(1)
            ],
            [
                'store_id' => $serviceCenters[1] ?? 2,
                'reference_no' => 'STK-2024-01-003',
                'stock_date' => '2024-01-13',
                'status' => 'Open',
                'description' => 'Weekly stock check',
                'start_date' => '2024-01-13',
                'end_date' => '2024-01-18',
                'created_by' => $users[0] ?? 1,
                'updated_by' => $users[0] ?? 1,
                'created_at' => now()->subDays(2),
                'updated_at' => now()->subDays(2)
            ]
        ];

        foreach ($sessions as $session) {
            DB::table('stock_taking_sessions')->insert($session);
        }

        $this->command->info('Stock taking sessions seeded successfully!');
    }
}
