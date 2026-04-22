<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\EducationLevel;
use App\Models\EducationQualification;

class EducationSeeder extends Seeder
{
    public function run(): void
    {
        $levels = [
            'Secondary' => [
                'SSC' => 1,
            ],
            'Higher Secondary' => [
                'HSC' => 1,
            ],
            'Under Graduation' => [
                'Semester 1' => 1,
                'Semester 2' => 2,
                'Semester 3' => 3,
                'Semester 4' => 4,
                'Semester 5' => 5,
                'Semester 6' => 6,
            ],
            'Post Graduation' => [
                'Semester 1' => 1,
                'Semester 2' => 2,
                'Semester 3' => 3,
                'Semester 4' => 4,
            ],
            'Doctoral Degree' => [
                'Ph.D' => 1,
            ],
        ];

        $levelOrder = 1;
        foreach ($levels as $levelName => $qualifications) {
            $level = EducationLevel::create([
                'name' => $levelName,
                'sequence_order' => $levelOrder++,
            ]);

            foreach ($qualifications as $qualName => $qualOrder) {
                EducationQualification::create([
                    'education_level_id' => $level->id,
                    'name' => $qualName,
                    'sequence_order' => $qualOrder,
                ]);
            }
        }
    }
}
