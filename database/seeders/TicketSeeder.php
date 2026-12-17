<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Location;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Database\Seeder;

class TicketSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $users = User::where('role', User::ROLE_USER)->get();
        $agents = User::where('role', User::ROLE_AGENT)->get();
        $categories = Category::all();
        $locations = Location::all();

        $statuses = ['open', 'open', 'in_progress', 'in_progress', 'resolved', 'closed'];

        foreach ($statuses as $status) {
            Ticket::factory()->create([
                'status' => $status,
                'user_id' => $users->random()->id,
                // Tiket dobija agenta tek kada ga admin dodeli (status "U obradi").
                'agent_id' => $status === 'open' ? null : $agents->random()->id,
                'category_id' => $categories->random()->id,
                'location_id' => $locations->random()->id,
            ]);
        }
    }
}
