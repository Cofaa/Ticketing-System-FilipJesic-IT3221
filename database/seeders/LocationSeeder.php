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
            ['name' => 'Učionica 101', 'building' => 'Zgrada A', 'floor' => 1],
            ['name' => 'Računarska laboratorija 1', 'building' => 'Zgrada A', 'floor' => 2],
            ['name' => 'Amfiteatar', 'building' => 'Zgrada B', 'floor' => 0],
            ['name' => 'Studentska služba', 'building' => 'Zgrada B', 'floor' => 1],
            ['name' => 'Biblioteka', 'building' => 'Zgrada C', 'floor' => 2],
        ];

        foreach ($locations as $location) {
            Location::create($location);
        }
    }
}
