<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class ExamCommitteePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $examCategory = \App\Models\PermissionCategory::firstOrCreate(
            ['name' => 'Examination'],
            ['id' => \Illuminate\Support\Str::ulid()]
        );
        $masterCategory = \App\Models\PermissionCategory::firstOrCreate(
            ['name' => 'Master Data'],
            ['id' => \Illuminate\Support\Str::ulid()]
        );

        $permissions = [
            ['name' => 'manage-grading-systems', 'description' => 'Manage Grading Systems', 'category_id' => $masterCategory->id],
            ['name' => 'manage-exams', 'description' => 'Create and manage exams', 'category_id' => $examCategory->id],
            ['name' => 'manage-examiners', 'description' => 'Assign examiners to various exams', 'category_id' => $examCategory->id],
            ['name' => 'approve-exam-forms', 'description' => 'Approve ATKT or additional exam application forms', 'category_id' => $examCategory->id],
            ['name' => 'manage-courses-subjects', 'description' => 'Manage courses, subjects, POs, and COs', 'category_id' => $masterCategory->id],
            ['name' => 'declare-results', 'description' => 'Declare results for courses', 'category_id' => $examCategory->id],
        ];

        $role = \App\Models\Role::firstOrCreate(
            ['name' => 'Exam Committee'],
            [
                'id' => \Illuminate\Support\Str::ulid(),
                'description' => 'Handles examination, grading, results, and curriculum setups',
                'is_active' => true
            ]
        );

        foreach ($permissions as $permData) {
            $permission = \App\Models\Permission::firstOrCreate(
                ['name' => $permData['name']],
                [
                    'id' => \Illuminate\Support\Str::ulid(),
                    'description' => $permData['description'],
                    'category_id' => $permData['category_id'],
                    'is_active' => true
                ]
            );

            \App\Models\RoleHasPermission::firstOrCreate([
                'role_id' => $role->id,
                'permission_id' => $permission->id
            ]);
        }
    }
}
