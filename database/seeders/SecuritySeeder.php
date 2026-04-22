<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\AuthorizedMachine;

class SecuritySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $admin = User::where('email', 'admin@ems.edu')->first();
        if ($admin) {
            AuthorizedMachine::updateOrCreate(
                ['user_id' => $admin->id, 'ip_address' => '127.0.0.1'],
                ['device_name' => 'Local Admin PC', 'is_active' => true, 'created_by' => $admin->id]
            );
            
            AuthorizedMachine::updateOrCreate(
                ['user_id' => $admin->id, 'ip_address' => '::1'],
                ['device_name' => 'Local Admin PC (IPv6)', 'is_active' => true, 'created_by' => $admin->id]
            );
        }
        
        $teacher = User::where('email', 'teacher@ems.edu')->first();
        if ($teacher) {
            AuthorizedMachine::updateOrCreate(
                ['user_id' => $teacher->id, 'ip_address' => '127.0.0.1'],
                ['device_name' => 'Teacher Home PC', 'is_active' => true, 'created_by' => $admin->id ?? null]
            );
        }
    }
}
