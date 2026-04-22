<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class HelplineDeskSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $supportCategory = \App\Models\PermissionCategory::firstOrCreate(
            ['name' => 'Support Desk'],
            ['id' => \Illuminate\Support\Str::ulid()]
        );

        $permissions = [
            ['name' => 'manage-support-tickets', 'description' => 'Manage Support Tickets', 'category_id' => $supportCategory->id],
            ['name' => 'manage-faqs', 'description' => 'Manage Chatbot FAQs', 'category_id' => $supportCategory->id],
        ];

        foreach ($permissions as $permData) {
            \App\Models\Permission::firstOrCreate(
                ['name' => $permData['name']],
                array_merge($permData, ['id' => \Illuminate\Support\Str::ulid()])
            );
        }

        $helplineDeskRole = \App\Models\Role::firstOrCreate(
            ['name' => 'Helpline Desk'],
            ['id' => \Illuminate\Support\Str::ulid(), 'description' => 'User support, tickets and FAQs management role']
        );

        $helplineDeskRole->permissions()->syncWithoutDetaching(
            \App\Models\Permission::whereIn('name', collect($permissions)->pluck('name'))->pluck('id')
        );
        
        // Let's create some dummy FAQs
        \App\Models\Faq::firstOrCreate(['question' => 'How to apply for ATKT?'], ['id' => \Illuminate\Support\Str::ulid(), 'answer' => 'You can apply for ATKT exams through the Student Portal under Enrolments module.', 'category' => 'Exam', 'is_active' => true]);
        \App\Models\Faq::firstOrCreate(['question' => 'What if I fail in an exam?'], ['id' => \Illuminate\Support\Str::ulid(), 'answer' => 'Do not panic. You can always apply for Re-evaluations or ATKT later. Please contact Exam Committee if you face any issues.', 'category' => 'General', 'is_active' => true]);
        \App\Models\Faq::firstOrCreate(['question' => 'How can I get a Photocopy of my answersheet?'], ['id' => \Illuminate\Support\Str::ulid(), 'answer' => 'A specific form for Photocopy-Review will be opened. Fill it under Enrolment > Special Forms.', 'category' => 'Exam', 'is_active' => true]);
    }
}
