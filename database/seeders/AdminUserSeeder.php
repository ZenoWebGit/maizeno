<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $email = config('backoffice.admin.email');
        $password = config('backoffice.admin.password');

        if (blank($email) || blank($password)) {
            $this->command?->warn('Amministratore non creato: imposta BACKOFFICE_ADMIN_EMAIL e BACKOFFICE_ADMIN_PASSWORD nel file .env.');

            return;
        }

        User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => config('backoffice.admin.name'),
                'password' => $password,
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
