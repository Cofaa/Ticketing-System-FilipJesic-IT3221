<?php

namespace Database\Seeders;

use App\Models\Location;
use Illuminate\Database\Seeder;

class LocationSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $locations = [
            ['name' => 'Računarska učionica RAF 1', 'building' => 'Zgrada A', 'floor' => 1],
            ['name' => 'Računarska učionica RAF 2', 'building' => 'Zgrada A', 'floor' => 2],
            ['name' => 'Amfiteatar', 'building' => 'Zgrada A', 'floor' => 0],
            ['name' => 'Biblioteka', 'building' => 'Zgrada B', 'floor' => 0],
            ['name' => 'Studentska služba', 'building' => 'Zgrada B', 'floor' => 1],
        ];

        foreach ($locations as $location) {
            Location::create($location);
        }
    }
}
