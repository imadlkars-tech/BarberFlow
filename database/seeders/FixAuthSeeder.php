<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class FixAuthSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            ['email' => 'admin@barberflow.com', 'role' => 'admin'],
            ['email' => 'barber@barberflow.com', 'role' => 'barber'],
            ['email' => 'client@barberflow.com', 'role' => 'client'],
        ];

        foreach ($users as $userData) {
            User::updateOrCreate(
                ['email' => $userData['email']],
                [
                    'password' => Hash::make('password'),
                    'role' => $userData['role'],
                    'name' => ucfirst(explode('@', $userData['email'])[0]),
                ]
            );
        }
    }
}
