<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Računar', 'description' => 'Desktop računari, monitori, tastature i miševi.'],
            ['name' => 'Štampač', 'description' => 'Štampači, skeneri i fotokopir aparati.'],
            ['name' => 'Mreža', 'description' => 'Internet, Wi-Fi i mrežne utičnice.'],
            ['name' => 'Projektor', 'description' => 'Projektori, platna i kablovi za prezentacije.'],
            ['name' => 'Softver', 'description' => 'Instalacija i problemi sa programima i nalozima.'],
        ];

        foreach ($categories as $category) {
            Category::create($category);
        }
    }
}
