<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // Step 1: Seed global system settings
        $this->call(GlobalSettingsSeeder::class);

        // Step 2: Seed all roles, permission categories, permissions, and assign them
        $this->call(RolesAndPermissionsSeeder::class);

        // Step 3: Create one demo user per role for easy testing
        $this->call(DemoUsersSeeder::class);
        $this->call(SecuritySeeder::class);
    }
}
