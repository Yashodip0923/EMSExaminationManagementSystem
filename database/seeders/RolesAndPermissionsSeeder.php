<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use App\Models\PermissionCategory;
use App\Models\Permission;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // ══════════════════════════════════════════════════════════════
        //  1. ROLES
        // ══════════════════════════════════════════════════════════════
        $rolesData = [
            ['name' => 'Admin',               'description' => 'Full system access. Manages all data and users.'],
            ['name' => 'Principal',           'description' => 'Head of institution. Approves exam schedules and results.'],
            ['name' => 'HOD',                 'description' => 'Head of Department. Manages department staff and courses.'],
            ['name' => 'Exam Committee',      'description' => 'Oversees examination scheduling, timetables and result processing.'],
            ['name' => 'Teacher',             'description' => 'Faculty member. Enters marks and manages assigned subjects.'],
            ['name' => 'Examiner',            'description' => 'Authorized to check papers and enter marks in secure sessions.'],
            ['name' => 'Admission Committee', 'description' => 'Manages student admissions and document verification.'],
            ['name' => 'Clerk',               'description' => 'Administrative clerk. Handles enrollment and fee collection.'],
            ['name' => 'Helpline Desk',       'description' => 'Support staff. Assists students with queries.'],
            ['name' => 'Student',             'description' => 'Enrolled student. Can view own results and submit documents.'],
        ];

        $roles = [];
        foreach ($rolesData as $data) {
            $role = Role::withTrashed()->where('name', $data['name'])->first();
            if ($role) {
                $role->restore();
                $role->update(['description' => $data['description'], 'is_active' => true]);
            } else {
                $role = Role::create([
                    'name'        => $data['name'],
                    'description' => $data['description'],
                    'is_active'   => true,
                ]);
            }
            $roles[$data['name']] = $role;
            $this->command->info("✓ Role: {$role->name}");
        }

        // ══════════════════════════════════════════════════════════════
        //  2. PERMISSION CATEGORIES & PERMISSIONS
        // ══════════════════════════════════════════════════════════════
        $schema = [
            'System Administration' => [
                'system.manage-roles'               => 'Create, edit, and delete system roles',
                'system.manage-permissions'         => 'Create, edit, and delete permissions',
                'system.assign-role-permissions'    => 'Assign permissions to roles',
                'system.manage-users'               => 'Create and manage all system users',
                'system.manage-authorized-machines' => 'Authorize or block machines for secure operations',
                'system.view-audit-logs'            => 'View system audit and access logs',
                'system.manage-master-data'         => 'Manage all master data (streams, levels, departments, etc.)',
            ],
            'User Management' => [
                'users.view'             => 'View user profiles',
                'users.create'           => 'Create new user accounts',
                'users.edit'             => 'Edit existing user accounts',
                'users.delete'           => 'Soft-delete user accounts',
                'users.verify-documents' => 'Verify or reject uploaded user documents',
                'users.upload-documents' => 'Upload personal documents',
                'users.view-own-profile' => 'View and update own profile information',
            ],
            'Academic Structure' => [
                'academic.manage-academic-years' => 'Manage academic years',
                'academic.manage-financial-years'=> 'Manage financial years',
                'academic.manage-departments'    => 'Create and edit departments',
                'academic.manage-programs'       => 'Create and edit programs',
                'academic.manage-courses'        => 'Create and edit courses',
                'academic.manage-semesters'      => 'Create and edit semesters',
                'academic.manage-subjects'       => 'Create and edit subjects, verticals, and types',
                'academic.view-curriculum'       => 'View course curriculum and subjects',
            ],
            'Staff Management' => [
                'staff.manage-subject-assignments' => 'Assign teachers to subjects',
                'staff.manage-marks-sessions'      => 'Open and lock marks entry sessions',
                'staff.manage-principal-history'   => 'Record principal assignment history',
                'staff.view-department-staff'      => 'View all staff in own department',
                'staff.view-all-staff'             => 'View all staff across all departments',
            ],
            'Examination Management' => [
                'exam.manage-exam-events'    => 'Create and manage exam events',
                'exam.manage-scheduling'     => 'Schedule courses in exam events',
                'exam.manage-timetable'      => 'Create and manage exam hall timetables',
                'exam.view-timetable'        => 'View exam timetable',
                'exam.manage-exam-types'     => 'Manage exam types (Internal, External, etc.)',
                'exam.approve-registrations' => 'Approve or reject student exam registrations',
                'exam.view-registrations'    => 'View student exam registrations',
                'exam.declare-results'       => 'Officially declare and publish exam results',
            ],
            'Marks & Results' => [
                'marks.enter'           => 'Enter marks for assigned subjects',
                'marks.edit-own'        => 'Edit marks entered by self (before lock)',
                'marks.edit-any'        => 'Edit marks entered by any teacher',
                'marks.lock-session'    => 'Lock a marks entry session',
                'marks.view-own-subject'=> 'View marks summary for assigned subject',
                'marks.view-all'        => 'View all marks across all subjects',
                'marks.view-own-results'=> 'View own exam results',
                'marks.process-results' => 'Trigger result processing and grading',
            ],
            'Student Enrollment' => [
                'enrollment.manage'           => 'Manage student course enrollments',
                'enrollment.view-all'         => 'View all student enrollments',
                'enrollment.view-own'         => 'View own enrollment and course status',
                'enrollment.register-exam'    => 'Apply for exam registration',
                'enrollment.view-exam-status' => 'View own exam registration status',
            ],
            'Reports & Analytics' => [
                'reports.exam-results'     => 'View and download exam result reports',
                'reports.attendance'       => 'View attendance reports',
                'reports.marks-summary'    => 'View marks summary across courses',
                'reports.student-progress' => 'View individual student progress reports',
                'reports.export'           => 'Export reports to PDF/Excel',
            ],
        ];

        $allPerms = [];

        foreach ($schema as $categoryName => $permissions) {
            $category = PermissionCategory::firstOrCreate(
                ['name' => $categoryName],
                ['view_name' => $categoryName, 'is_active' => true]
            );

            foreach ($permissions as $key => $description) {
                $perm = Permission::withTrashed()->where('name', $key)->first();
                if ($perm) {
                    $perm->restore();
                    $perm->update(['description' => $description, 'category_id' => $category->id, 'is_active' => true]);
                } else {
                    $perm = Permission::create([
                        'name'        => $key,
                        'category_id' => $category->id,
                        'description' => $description,
                        'is_active'   => true,
                    ]);
                }
                $allPerms[$key] = $perm;
            }
        }

        $this->command->info('✓ Permissions seeded: ' . count($allPerms));

        // ══════════════════════════════════════════════════════════════
        //  3. PERMISSION ASSIGNMENTS PER ROLE (Using DB directly to
        //     avoid soft-delete unique constraint conflict with sync())
        // ══════════════════════════════════════════════════════════════
        $rolePermissions = [

            'Admin' => array_keys($allPerms),

            'Principal' => [
                'users.view', 'users.view-own-profile',
                'academic.view-curriculum', 'academic.manage-academic-years',
                'staff.view-all-staff', 'staff.manage-principal-history',
                'exam.view-timetable', 'exam.approve-registrations', 'exam.view-registrations',
                'exam.manage-exam-events', 'exam.declare-results',
                'marks.view-all', 'marks.process-results',
                'enrollment.view-all',
                'reports.exam-results', 'reports.marks-summary', 'reports.student-progress', 'reports.export',
            ],

            'HOD' => [
                'users.view', 'users.view-own-profile',
                'academic.view-curriculum', 'academic.manage-subjects', 'academic.manage-semesters',
                'staff.view-department-staff', 'staff.manage-subject-assignments',
                'exam.view-timetable', 'exam.view-registrations',
                'marks.view-own-subject', 'marks.view-all', 'marks.lock-session',
                'enrollment.view-all',
                'reports.exam-results', 'reports.marks-summary', 'reports.student-progress',
            ],

            'Exam Committee' => [
                'users.view', 'users.view-own-profile',
                'academic.view-curriculum',
                'exam.manage-exam-events', 'exam.manage-scheduling', 'exam.manage-timetable',
                'exam.view-timetable', 'exam.manage-exam-types',
                'exam.approve-registrations', 'exam.view-registrations', 'exam.declare-results',
                'marks.view-all', 'marks.process-results', 'marks.lock-session',
                'enrollment.view-all',
                'reports.exam-results', 'reports.marks-summary', 'reports.export',
            ],

            'Teacher' => [
                'users.view-own-profile',
                'academic.view-curriculum',
                'staff.view-department-staff',
                'exam.view-timetable', 'exam.view-registrations',
                'marks.enter', 'marks.edit-own', 'marks.view-own-subject',
                'enrollment.view-all',
                'reports.marks-summary',
            ],

            'Clerk' => [
                'users.view', 'users.create', 'users.edit', 'users.view-own-profile',
                'users.verify-documents',
                'academic.view-curriculum',
                'enrollment.manage', 'enrollment.view-all',
                'exam.view-registrations', 'exam.view-timetable',
                'reports.exam-results', 'reports.student-progress',
            ],

            'Helpline Desk' => [
                'users.view', 'users.view-own-profile',
                'users.verify-documents',
                'academic.view-curriculum',
                'enrollment.view-all', 'enrollment.view-exam-status',
                'exam.view-timetable', 'exam.view-registrations',
                'reports.student-progress',
            ],

            'Student' => [
                'users.view-own-profile',
                'users.upload-documents',
                'academic.view-curriculum',
                'enrollment.view-own', 'enrollment.register-exam', 'enrollment.view-exam-status',
                'exam.view-timetable',
                'marks.view-own-results',
            ],
        ];

        foreach ($rolePermissions as $roleName => $permKeys) {
            if (!isset($roles[$roleName])) continue;
            $role = $roles[$roleName];

            $permIds = collect($permKeys)
                ->filter(fn($k) => isset($allPerms[$k]))
                ->map(fn($k) => $allPerms[$k]->id)
                ->toArray();

            // Delete existing (hard delete including soft-deleted rows to avoid unique conflict)
            DB::table('role_has_permissions')->where('role_id', $role->id)->delete();

            // Re-insert fresh
            foreach ($permIds as $permId) {
                DB::table('role_has_permissions')->insert([
                    'id'            => \Illuminate\Support\Str::ulid(),
                    'role_id'       => $role->id,
                    'permission_id' => $permId,
                    'is_active'     => true,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }

            $this->command->info("  → {$role->name}: " . count($permIds) . ' permissions assigned');
        }

        // ══════════════════════════════════════════════════════════════
        //  4. DEFAULT ADMIN USER
        // ══════════════════════════════════════════════════════════════
        $adminRole = $roles['Admin'];
        $admin = User::firstOrCreate(
            ['email' => 'admin@college.edu'],
            [
                'first_name'      => 'System',
                'last_name'       => 'Admin',
                'password'        => Hash::make('password'),
                'default_role_id' => $adminRole->id,
                'is_active'       => true,
            ]
        );
        if ($admin->wasRecentlyCreated) {
            DB::table('user_has_roles')->insert([
                'id'         => \Illuminate\Support\Str::ulid(),
                'model_id'   => $admin->id,
                'model_type' => User::class,
                'role_id'    => $adminRole->id,
                'is_active'  => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            
            // Assign default permissions
            $permissionIds = $adminRole->permissions()->pluck('permissions.id')->toArray();
            foreach ($permissionIds as $permId) {
                DB::table('user_role_has_permissions')->insert([
                    'id'            => \Illuminate\Support\Str::ulid(),
                    'model_id'      => $admin->id,
                    'model_type'    => User::class,
                    'permission_id' => $permId,
                    'is_active'     => true,
                    'created_at'    => now(),
                    'updated_at'    => now(),
                ]);
            }
            $this->command->info("✓ Admin user created: admin@college.edu / password");
        } else {
            $this->command->warn("  Admin user already exists — skipped.");
        }

        $this->command->newLine();
        $this->command->info('═══════════════════════════════════════');
        $this->command->info('  Roles & Permissions seeding complete!');
        $this->command->info('  Roles: '       . count($roles));
        $this->command->info('  Permissions: ' . count($allPerms));
        $this->command->info('═══════════════════════════════════════');
    }
}
