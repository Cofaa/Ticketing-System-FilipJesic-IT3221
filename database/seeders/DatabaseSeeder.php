<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Demo nalozi sa poznatim emailom; lozinka za sve je "password".
        User::factory()->admin()->create([
            'name' => 'Admin Helpdesk',
            'email' => 'admin@helpdesk.test',
            'password' => 'password',
        ]);

        User::factory()->agent()->create([
            'name' => 'Agent Helpdesk',
            'email' => 'agent@helpdesk.test',
            'password' => 'password',
        ]);

        User::factory()->create([
            'name' => 'Korisnik Helpdesk',
            'email' => 'user@helpdesk.test',
            'password' => 'password',
        ]);

        // Dodatni nasumični nalozi.
        User::factory()->agent()->count(2)->create();
        User::factory()->count(5)->create();

        $this->call([
            CategorySeeder::class,
            LocationSeeder::class,
            TicketSeeder::class,
            CommentSeeder::class,
        ]);
    }
}
