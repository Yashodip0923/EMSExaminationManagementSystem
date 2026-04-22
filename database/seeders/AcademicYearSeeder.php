<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\AcademicYear;

class AcademicYearSeeder extends Seeder
{
    public function run(): void
    {
        for ($year = 2000; $year <= 2025; $year++) {
            $title = $year . '-' . ($year + 1);
            $startDate = $year . '-06-01';
            $endDate = ($year + 1) . '-05-31';

            AcademicYear::firstOrCreate(
                ['title' => $title],
                [
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'is_active' => true
                ]
            );
        }
    }
}
