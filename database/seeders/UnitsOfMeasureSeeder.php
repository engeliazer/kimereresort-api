<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class UnitsOfMeasureSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $roles = [
            [
                'name' => 'Kilogram',
                'short_name' => 'Kg',
                'created_by' => '1',
            ],
            [
                'name' => 'PC',
                'short_name' => 'PC',
                'created_by' => '1',
            ],
            [
                'name' => 'Meter',
                'short_name' => 'm',
                'created_by' => '1',
            ],
            [
                'name' => 'Kilometer',
                'short_name' => 'Km',
                'created_by' => '1',
            ],
            [
                'name' => 'Liter',
                'short_name' => 'Ltr',
                'created_by' => '1',
            ],
        ];

        foreach ($roles as $role) {
            DB::table('unit_of_measures')->insert($role);
        }
    }
}
