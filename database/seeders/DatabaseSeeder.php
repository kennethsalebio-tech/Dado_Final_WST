<?php

namespace Database\Seeders;

use App\Models\Contribution;
use App\Models\Event;
use App\Models\Expense;
use App\Models\Guest;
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
        User::factory()->admin()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);

        User::factory()->staff()->create([
            'name' => 'Staff User',
            'email' => 'staff@example.com',
        ]);

        $organizer = User::factory()->create([
            'name' => 'Test User',
            'email' => 'test@example.com',
        ]);

        $events = Event::factory()
            ->count(3)
            ->for($organizer)
            ->create();

        $events->each(function (Event $event) use ($organizer) {
            Guest::factory()->count(8)->for($event)->create();
            Expense::factory()->count(4)->for($event)->for($organizer)->create();
            Contribution::factory()->count(3)->for($event)->create();
        });
    }
}
