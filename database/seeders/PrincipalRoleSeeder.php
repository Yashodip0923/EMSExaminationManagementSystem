<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class PrincipalRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $role = \App\Models\Role::firstOrCreate(
            ['name' => 'Principal'],
            ['id' => \Illuminate\Support\Str::ulid(), 'description' => 'Institutional head with system-wide oversight']
        );

        // Grant all permissions for simplicity or specific ones
        $permissions = \App\Models\Permission::all();
        $role->permissions()->sync($permissions->pluck('id'));
    }
}
