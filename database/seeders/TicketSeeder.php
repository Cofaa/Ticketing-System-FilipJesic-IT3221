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
        $categories = Category::pluck('id', 'name');
        $locations = Location::all();

        // [naslov, opis, kategorija, prioritet, status]
        $tickets = [
            ['Računar se ne pali', 'Računar na mestu 12 ne reaguje na dugme za paljenje, lampica ne svetli.', 'Računar', 'high', 'open'],
            ['Štampač javlja zaglavljen papir', 'Štampač stalno prijavljuje zaglavljen papir iako u njemu nema papira.', 'Štampač', 'medium', 'open'],
            ['Nema Wi-Fi signala', 'Na laptopovima se ne vidi mreža RAF-WiFi, ostale mreže se vide.', 'Mreža', 'high', 'open'],
            ['Potreban Visual Studio Code', 'Za vežbe iz programiranja potrebno je instalirati VS Code na sve računare.', 'Softver', 'low', 'open'],

            ['Projektor prikazuje mutnu sliku', 'Slika na platnu je mutna i žućkasta, podešavanje fokusa ne pomaže.', 'Projektor', 'medium', 'in_progress'],
            ['Računar se često restartuje', 'Računar na mestu 5 se sam restartuje na svakih desetak minuta.', 'Računar', 'high', 'in_progress'],
            ['Spor internet', 'Stranice se učitavaju sporo, preuzimanje fajlova traje predugo.', 'Mreža', 'medium', 'in_progress'],

            ['Prazan toner', 'Štampač štampa blede stranice, potrebno je zameniti toner.', 'Štampač', 'low', 'resolved'],
            ['Istekla licenca za Office', 'Word i Excel prijavljuju da licenca nije aktivna.', 'Softver', 'medium', 'resolved'],
            ['Ne radi HDMI kabl', 'Laptop povezan HDMI kablom se ne prikazuje na projektoru.', 'Projektor', 'medium', 'resolved'],

            ['Ne radi miš', 'Miš na mestu 8 ne reaguje, zamenjene su baterije.', 'Računar', 'low', 'closed'],
            ['Mrežna utičnica ne radi', 'Mrežni kabl uključen u utičnicu kod table nema konekciju.', 'Mreža', 'medium', 'closed'],
        ];

        foreach ($tickets as [$title, $description, $category, $priority, $status]) {
            Ticket::create([
                'title' => $title,
                'description' => $description,
                'priority' => $priority,
                'status' => $status,
                'user_id' => $users->random()->id,
                // Otvoren tiket još niko nije preuzeo.
                'agent_id' => $status === 'open' ? null : $agents->random()->id,
                'category_id' => $categories[$category],
                'location_id' => $locations->random()->id,
            ]);
        }
    }
}
