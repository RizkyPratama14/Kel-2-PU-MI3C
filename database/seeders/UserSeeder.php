<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Task 1 (US-2001): Seeder akun default Admin, Owner, dan Penyewa uji coba.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            [
                'name'              => 'Admin Digicam Padang',
                'email'             => 'admin@digicampadang.com',
                'no_whatsapp'       => '083181125461',
                'role'              => 'admin',
                'password'          => Hash::make('admin123'),
                'email_verified_at' => now(),
            ],
            [
                'name'              => 'Owner Digicam Padang',
                'email'             => 'owner@digicampadang.com',
                'no_whatsapp'       => '083181125461',
                'role'              => 'owner',
                'password'          => Hash::make('owner123'),
                'email_verified_at' => now(),
            ],
            [
                'name'              => 'Test User',
                'email'             => 'test@example.com',
                'no_whatsapp'       => '081234567890',
                'role'              => 'penyewa',
                'password'          => Hash::make('password'),
                'email_verified_at' => now(),
            ],
        ];

        foreach ($accounts as $account) {
            User::updateOrCreate(
                ['email' => $account['email']],
                $account
            );
        }
    }
}
