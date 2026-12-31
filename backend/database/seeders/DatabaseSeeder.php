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
     * Password akun demo dibaca dari SEED_USER_PASSWORD agar tidak ada
     * kredensial yang tertulis di kode. Bila kosong, akun demo tidak dibuat.
     */
    public function run(): void
    {
        $password = env('SEED_USER_PASSWORD');

        if (empty($password)) {
            $this->command?->warn('SEED_USER_PASSWORD kosong: akun demo dilewati.');

            return;
        }

        User::firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => bcrypt($password),
            ]
        );
    }
}
