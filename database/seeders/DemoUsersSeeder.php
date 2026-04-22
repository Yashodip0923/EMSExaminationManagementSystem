<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\Role;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class DemoUsersSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->newLine();
        $this->command->line('Creating demo users...');

        // One demo user per role for development/testing
        $users = [
            [
                'role'       => 'Admin',
                'first_name' => 'System',
                'last_name'  => 'Admin',
                'email'      => 'admin@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Principal',
                'first_name' => 'Ramesh',
                'last_name'  => 'Sharma',
                'email'      => 'principal@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'HOD',
                'first_name' => 'Priya',
                'last_name'  => 'Mehta',
                'email'      => 'hod@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Exam Committee',
                'first_name' => 'Anil',
                'last_name'  => 'Joshi',
                'email'      => 'examcommittee@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Teacher',
                'first_name' => 'Sunita',
                'last_name'  => 'Patil',
                'email'      => 'teacher@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Examiner',
                'first_name' => 'Sanjay',
                'last_name'  => 'Vichare',
                'email'      => 'examiner@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Admission Committee',
                'first_name' => 'Meena',
                'last_name'  => 'Kulkarni',
                'email'      => 'admission@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Clerk',
                'first_name' => 'Vijay',
                'last_name'  => 'Desai',
                'email'      => 'clerk@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Helpline Desk',
                'first_name' => 'Kavya',
                'last_name'  => 'Nair',
                'email'      => 'helpdesk@college.edu',
                'password'   => 'password',
            ],
            [
                'role'       => 'Student',
                'first_name' => 'Arjun',
                'last_name'  => 'Kumar',
                'email'      => 'student@college.edu',
                'password'   => 'password',
            ],
        ];

        foreach ($users as $data) {
            $role = Role::where('name', $data['role'])->first();

            if (!$role) {
                $this->command->warn("  ⚠ Role '{$data['role']}' not found — skipping {$data['email']}");
                continue;
            }

            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'first_name'          => $data['first_name'],
                    'last_name'           => $data['last_name'],
                    'password'            => Hash::make($data['password']),
                    'default_role_id'     => $role->id,
                    'gender'              => 'Male',
                    'is_active'           => true,
                    'email_verified_at'   => now(),
                    'mobile1_verified_at' => now(),
                    'is_mobile1_verified' => true,
                ]
            );

            if ($user->wasRecentlyCreated) {
                // Use raw DB insert to avoid soft-delete unique constraint conflict
                DB::table('user_has_roles')->insertOrIgnore([
                    'id'         => \Illuminate\Support\Str::ulid(),
                    'model_id'   => $user->id,
                    'model_type' => User::class,
                    'role_id'    => $role->id,
                    'is_active'  => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

                // Assign default permissions from role directly to user
                $permissionIds = $role->permissions()->pluck('permissions.id')->toArray();
                foreach ($permissionIds as $permId) {
                    DB::table('user_role_has_permissions')->insertOrIgnore([
                        'id'            => \Illuminate\Support\Str::ulid(),
                        'model_id'      => $user->id,
                        'model_type'    => User::class,
                        'permission_id' => $permId,
                        'is_active'     => true,
                        'created_at'    => now(),
                        'updated_at'    => now(),
                    ]);
                }
                $this->command->info("  ✓ {$data['role']}: {$data['email']} / {$data['password']}");
            } else {
                $user->update([
                    'email_verified_at'   => now(),
                    'mobile1_verified_at' => now(),
                    'is_mobile1_verified' => true,
                ]);
                $this->command->warn("  → Already exists: {$data['email']} (Verification updated)");
            }
        }

        $this->command->newLine();
        $this->command->info('┌─────────────────────────────────────────────────────┐');
        $this->command->info('│  DEMO USER CREDENTIALS (password: password)          │');
        $this->command->info('├──────────────────────┬──────────────────────────────┤');
        $this->command->info('│  Role                │  Email                       │');
        $this->command->info('├──────────────────────┼──────────────────────────────┤');
        $this->command->info('│  Admin               │  admin@college.edu           │');
        $this->command->info('│  Principal           │  principal@college.edu       │');
        $this->command->info('│  HOD                 │  hod@college.edu             │');
        $this->command->info('│  Exam Committee      │  examcommittee@college.edu   │');
        $this->command->info('│  Teacher             │  teacher@college.edu         │');
        $this->command->info('│  Examiner            │  examiner@college.edu        │');
        $this->command->info('│  Admission Committee │  admission@college.edu       │');
        $this->command->info('│  Clerk               │  clerk@college.edu           │');
        $this->command->info('│  Helpline Desk       │  helpdesk@college.edu        │');
        $this->command->info('│  Student             │  student@college.edu         │');
        $this->command->info('└──────────────────────┴──────────────────────────────┘');
    }
}
