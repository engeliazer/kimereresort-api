<?php

namespace App\HotelManagement\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AmenitySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $amenities = [
            [
                'name' => 'WiFi',
                'description' => 'Free high-speed wireless internet access',
                'icon' => 'wifi',
                'category' => 'Connectivity',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Air Conditioning',
                'description' => 'Individual climate control',
                'icon' => 'snowflake',
                'category' => 'Comfort',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'TV',
                'description' => 'Flat-screen television with cable channels',
                'icon' => 'tv',
                'category' => 'Entertainment',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Mini Bar',
                'description' => 'In-room refrigerator with refreshments',
                'icon' => 'glass-martini',
                'category' => 'Food & Beverage',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Safe',
                'description' => 'In-room safe for valuables',
                'icon' => 'lock',
                'category' => 'Security',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Desk',
                'description' => 'Work desk with chair',
                'icon' => 'desk',
                'category' => 'Work Space',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Coffee Maker',
                'description' => 'In-room coffee and tea facilities',
                'icon' => 'coffee',
                'category' => 'Food & Beverage',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Hair Dryer',
                'description' => 'In-room hair dryer',
                'icon' => 'wind',
                'category' => 'Bathroom',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Iron & Board',
                'description' => 'Iron and ironing board',
                'icon' => 'tshirt',
                'category' => 'Laundry',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'name' => 'Room Service',
                'description' => '24-hour room service available',
                'icon' => 'utensils',
                'category' => 'Food & Beverage',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ];

        DB::table('hm_amenities')->insert($amenities);
    }
} 