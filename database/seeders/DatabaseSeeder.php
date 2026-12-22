<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Yalnızca yerel demo hesapları
        User::updateOrCreate(
            ['email' => 'yonetici@example.com'],
            ['name' => 'Demo Yönetici', 'password' => 'password', 'role' => User::ROLE_MANAGER]
        );

        User::updateOrCreate(
            ['email' => 'satisci@example.com'],
            ['name' => 'Demo Satışçı', 'password' => 'password', 'role' => User::ROLE_SALES]
        );
    }
}
