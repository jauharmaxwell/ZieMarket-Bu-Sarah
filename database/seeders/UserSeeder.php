<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $defaultUsers = [
            [
                'name' => 'Administrator',
                'email' => 'admin@ziemarket.test',
                'role' => 'admin',
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Kasir Utama',
                'email' => 'kasir@ziemarket.test',
                'role' => 'cashier',
                'password' => Hash::make('password'),
            ],
            [
                'name' => 'Staff Gudang',
                'email' => 'staff@ziemarket.test',
                'role' => 'staff',
                'password' => Hash::make('password'),
            ],
        ];

        foreach ($defaultUsers as $user) {
            User::firstOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'role' => $user['role'],
                    'password' => $user['password'],
                    'email_verified_at' => now(),
                ]
            );
        }

        if (User::count() < 15) {
            User::factory()->count(12)->create();
        }
    }
}
