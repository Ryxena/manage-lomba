<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\Registration;
use App\Models\Team;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::create([
            'name' => 'Admin',
            'email' => 'admin@gmail.com',
            'password' => Hash::make('password'),
            'role' => 'admin',
        ]);

        $users = User::factory(10)->create();

        $events = [
            [
                'title' => 'Web Design Competition',
                'description' => 'Lomba desain web tingkat nasional.',
                'registration_start' => now()->subDays(5),
                'registration_deadline' => now()->addDays(10),
                'event_date' => now()->addDays(15),
                'max_teams' => 20,
                'max_members' => 3,
                'price' => 50000,
            ],
            [
                'title' => 'Competitive Programming',
                'description' => 'Asah logika pemrogramanmu di sini.',
                'registration_start' => now()->subDays(2),
                'registration_deadline' => now()->addDays(5),
                'event_date' => now()->addDays(10),
                'max_teams' => 50,
                'max_members' => 1, // Solo
                'price' => 25000,
            ],
        ];

        foreach ($events as $eventData) {
            $event = Event::create($eventData);

            $leader = $users->random();
            $team = Team::create([
                'team_name' => 'Team ' . $event->title,
                'leader_id' => $leader->id,
                'is_solo' => $event->max_members === 1,
            ]);

            $team->members()->attach($leader->id);

            Registration::create([
                'team_id' => $team->id,
                'event_id' => $event->id,
                'payment_proof' => 'payments/dummy.jpg',
                'status' => 'pending',
            ]);
        }
    }
}
