<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the first accounts only. No inventory data.
     * CHANGE THESE PASSWORDS after the first login (Settings > Password).
     */
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'Admin@gmail.com'],
            ['name' => 'Group 7 Admin', 'password' => 'group7password', 'role' => User::ROLE_ADMIN, 'is_active' => true]
        );

        User::firstOrCreate(
            ['email' => 'Staff@gmail.com'],
            ['name' => 'Group 7 Staff', 'password' => 'group7password', 'role' => User::ROLE_STAFF, 'is_active' => true]
        );
    }
}
