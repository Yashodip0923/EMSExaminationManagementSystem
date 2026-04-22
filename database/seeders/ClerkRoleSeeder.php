<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ClerkRoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $accountsCategory = \App\Models\PermissionCategory::firstOrCreate(
            ['name' => 'Accounts & Fees'],
            ['id' => \Illuminate\Support\Str::ulid()]
        );

        $permissions = [
            ['name' => 'manage-fees', 'description' => 'Collect Fees and Generate Receipts', 'category_id' => $accountsCategory->id],
            ['name' => 'view-financial-reports', 'description' => 'View Multi-Dimensional Fee Reports', 'category_id' => $accountsCategory->id],
        ];

        foreach ($permissions as $perm) {
            \App\Models\Permission::firstOrCreate(
                ['name' => $perm['name']],
                ['id' => \Illuminate\Support\Str::ulid(), 'description' => $perm['description'], 'category_id' => $perm['category_id']]
            );
        }

        $clerkRole = \App\Models\Role::firstOrCreate(
            ['name' => 'Clerk'],
            ['id' => \Illuminate\Support\Str::ulid(), 'description' => 'Accountant responsible for fee collections']
        );

        $permissionIds = \App\Models\Permission::whereIn('name', ['manage-fees', 'view-financial-reports'])->pluck('id');
        $clerkRole->permissions()->sync($permissionIds);
    }
}
