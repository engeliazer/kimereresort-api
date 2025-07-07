<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ServiceCentersSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'N/A',
                'physical_address' => 'n/a',
                'postal_address' => 'n/a',
                'phone' => 'n/a',
                'email' => 'n/a',
            ]
        ];

        foreach ($roles as $role) {
            DB::table('service_centers')->insert($role);
        }
    }
}
