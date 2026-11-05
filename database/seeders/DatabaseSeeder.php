<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@siprokes.test'],
            ['name' => 'Admin Dinkes', 'password' => bcrypt('password')],
        );

        $this->call([
            PuskesmasSeeder::class,
            IndikatorSeeder::class,
            DataProfilSeeder::class, // data Profil Kesehatan 2023–2025
        ]);
    }
}
