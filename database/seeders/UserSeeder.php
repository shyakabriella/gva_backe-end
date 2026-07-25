<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the default dashboard users.
     */
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Super Admin
        |--------------------------------------------------------------------------
        */

        User::updateOrCreate(
            [
                'email' => 'superadmin@example.com',
            ],
            [
                'name' => 'Super Administrator',
                'phone' => '0788000001',
                'role' => User::ROLE_SUPER_ADMIN,
                'password' => 'SuperAdmin@123',
                'email_verified_at' => now(),
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Admin
        |--------------------------------------------------------------------------
        */

        User::updateOrCreate(
            [
                'email' => 'admin@example.com',
            ],
            [
                'name' => 'Administrator',
                'phone' => '0788000002',
                'role' => User::ROLE_ADMIN,
                'password' => 'Admin@123',
                'email_verified_at' => now(),
            ]
        );
    }
}