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
        $this->call([
            ReservationSeeder::class,
        ]);

        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            User::factory()->make([
                'name' => 'Admin User',
                'email' => 'admin@example.com',
            ])->toArray()
        );
    }
}
