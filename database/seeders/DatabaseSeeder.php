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
     *
     * Demo nalozi (lozinka za sve: "password"):
     *  admin@helpdesk.test – Admin
     *  agent@helpdesk.test – Agent
     *  user@helpdesk.test  – User
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'Ana Admin',
            'email' => 'admin@helpdesk.test',
        ]);

        User::factory()->agent()->create([
            'name' => 'Miloš Agent',
            'email' => 'agent@helpdesk.test',
        ]);

        User::factory()->create([
            'name' => 'Jelena Korisnik',
            'email' => 'user@helpdesk.test',
        ]);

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
