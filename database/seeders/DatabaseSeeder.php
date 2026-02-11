<?php

namespace Database\Seeders;

use App\Models\auth\User;
use App\Models\customers\Customers;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call([
            UserSeeder::class,
            RolesSeeder::class,
            UnitsOfMeasureSeeder::class,
            VendorSeeder::class,
            CustomerSeeder::class,
            ServiceCentersSeeder::class,
            ApprovalProcessesSeeder::class,
            ApprovalStepsSeeder::class,
        ]);
    }
}
