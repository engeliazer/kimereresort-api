<?php

namespace Database\Seeders;

use App\HotelManagement\Models\Accommodation;
use Illuminate\Database\Seeder;

class AccommodationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Accommodation::create([
            'name' => 'Deluxe Room',
            'description' => 'Spacious room with city view',
            'type' => 'room',
            'status' => 'active',
            'capacity' => 2,
            'price_per_night' => 150.00,
            'amenities' => ['WiFi', 'TV', 'Mini Bar', 'Air Conditioning']
        ]);

        Accommodation::create([
            'name' => 'Executive Suite',
            'description' => 'Luxury suite with separate living area',
            'type' => 'suite',
            'status' => 'active',
            'capacity' => 4,
            'price_per_night' => 300.00,
            'amenities' => ['WiFi', 'TV', 'Mini Bar', 'Air Conditioning', 'Living Room', 'Kitchen']
        ]);
    }
} 