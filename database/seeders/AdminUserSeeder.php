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
        User::query()->updateOrCreate(
            ['email' => config('backoffice.admin.email')],
            [
                'name' => config('backoffice.admin.name'),
                'password' => config('backoffice.admin.password'),
                'is_admin' => true,
                'email_verified_at' => now(),
            ],
        );
    }
}
