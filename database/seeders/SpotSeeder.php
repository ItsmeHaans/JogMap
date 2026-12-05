<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
        use App\Models\Spot;


class SpotSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {

Spot::insert([
    ['name' => 'Lake Park',        'description' => 'Jogging di sekitar danau', 'lat' => -6.2310, 'lng' => 106.6560, 'created_at' => now(), 'updated_at' => now()],
    ['name' => 'Alam Sutera Town Center', 'description' => 'Area pusat kawasan', 'lat' => -6.2250, 'lng' => 106.6510, 'created_at' => now(), 'updated_at' => now()],
    ['name' => 'Jalan Jalur Sutera', 'description' => 'Rute lari lurus', 'lat' => -6.2200, 'lng' => 106.6460, 'created_at' => now(), 'updated_at' => now()],
]);
    }
}
