<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class VendorSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Not Registered',
                'email' => 'n/a',
                'phone' => 'n/a',
                'address' => 'n/a',
                'created_by' => '1',
                'updated_by' => '1',
            ]
        ];

        foreach ($roles as $role) {
            DB::table('vendors')->insert($role);
        }
    }
}
