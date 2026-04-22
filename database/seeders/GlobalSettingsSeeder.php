<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class GlobalSettingsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $studentRole = \App\Models\Role::where('name', 'Student')->first();
        $studentRoleId = $studentRole ? $studentRole->id : null;

        $settings = [
            ['key' => 'system_logo', 'value' => '/images/logo.png', 'type' => 'string'],
            ['key' => 'system_name', 'value' => 'Exam Management System', 'type' => 'string'],
            ['key' => 'maintenance_mode', 'value' => 'off', 'type' => 'string'],
            ['key' => 'maintenance_until', 'value' => null, 'type' => 'string'],
            ['key' => 'registration_active', 'value' => '1', 'type' => 'boolean'],
            ['key' => 'default_role_id', 'value' => $studentRoleId, 'type' => 'string'],
            ['key' => 'show_role_selection', 'value' => '0', 'type' => 'boolean'],
            ['key' => 'site_construction_mode', 'value' => '0', 'type' => 'boolean'],
            ['key' => 'disable_subject_selection', 'value' => '0', 'type' => 'boolean'],
            ['key' => 'disable_course_selection', 'value' => '0', 'type' => 'boolean'],
        ];

        foreach ($settings as $setting) {
            \App\Models\GlobalSetting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
