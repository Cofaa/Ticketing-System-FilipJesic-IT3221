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
            'Računar' => 'Kvarovi na stonim računarima i laptopovima: ne pali se, zamrzava se, oštećen hardver.',
            'Štampač' => 'Problemi sa štampanjem i skeniranjem: zaglavljen papir, prazan toner, štampač nije dostupan.',
            'Mreža' => 'Internet i lokalna mreža: nema konekcije, spor Wi-Fi, neispravna mrežna utičnica.',
            'Projektor' => 'Projektori i oprema u učionicama: nema slike, neispravan kabl, daljinski upravljač.',
            'Softver' => 'Instalacija i rad programa: licence, ažuriranja, greške pri pokretanju aplikacija.',
        ];

        foreach ($categories as $name => $description) {
            Category::create([
                'name' => $name,
                'description' => $description,
            ]);
        }
    }
}
