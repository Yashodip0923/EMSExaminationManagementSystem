<?php

namespace App\Services;

use App\Models\Subject;

class AiService
{
    /**
     * Simulate AI analysis for topic weightage.
     */
    public function getTopicWeightage(Subject $subject)
    {
        // In a real application, this would call Gemini/OpenAI API
        // analyzing previous question papers and syllabus.
        
        return [
            ['topic' => 'Unit 1: Fundamentals', 'weightage' => 15, 'difficulty' => 'Easy'],
            ['topic' => 'Unit 2: Advanced Logic', 'weightage' => 25, 'difficulty' => 'Level 3'],
            ['topic' => 'Unit 3: Integration', 'weightage' => 30, 'difficulty' => 'Level 5'],
            ['topic' => 'Unit 4: Case Studies', 'weightage' => 20, 'difficulty' => 'Level 2'],
            ['topic' => 'Unit 5: Future trends', 'weightage' => 10, 'difficulty' => 'Easy'],
        ];
    }

    /**
     * Simulate AI Question Paper generation.
     */
    public function generateQuestionPaper(Subject $subject)
    {
        return [
            [
                'section' => 'Section A (Multiple Choice)',
                'questions' => [
                    'What is the primary function of a logic gate?',
                    'Define the term "Integration" in context of system design.',
                ]
            ],
            [
                'section' => 'Section B (Brief Answers)',
                'questions' => [
                    'Compare and contrast between synchronous and asynchronous logic.',
                    'Draw a block diagram of a standard CPU architecture.',
                ]
            ],
            [
                'section' => 'Section C (Detailed Case Study)',
                'questions' => [
                    'Analyze the weightage of Unit 3 in previous 5 years and explain why it is increasing.',
                ]
            ]
        ];
    }
}
