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
        $this->call(AdminUserSeeder::class);

        User::query()->updateOrCreate(
            ['email' => 'giulia@maizeno.it'],
            [
                'name' => 'Giulia Bianchi',
                'password' => 'password',
                'is_admin' => false,
                'email_verified_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'luca@maizeno.it'],
            [
                'name' => 'Luca Verdi',
                'password' => 'password',
                'is_admin' => false,
                'email_verified_at' => now(),
            ],
        );
    }
}
