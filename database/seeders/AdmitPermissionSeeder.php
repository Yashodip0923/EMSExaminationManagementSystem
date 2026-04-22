<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class AdmitPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $category = \App\Models\PermissionCategory::firstOrCreate(
            ['name' => 'Admissions'],
            ['id' => \Illuminate\Support\Str::ulid()]
        );

        $permission = \App\Models\Permission::firstOrCreate(
            ['name' => 'admit-students'],
            [
                'id' => \Illuminate\Support\Str::ulid(),
                'description' => 'Can verify documents and enroll students for academic year',
                'category_id' => $category->id,
                'is_active' => true
            ]
        );

        $role = \App\Models\Role::firstOrCreate(
            ['name' => 'Admission Committee'],
            [
                'id' => \Illuminate\Support\Str::ulid(),
                'description' => 'Handles student admissions and document verifications',
                'is_active' => true
            ]
        );

        \App\Models\RoleHasPermission::firstOrCreate([
            'role_id' => $role->id,
            'permission_id' => $permission->id
        ]);
    }
}
