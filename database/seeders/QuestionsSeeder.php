<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class QuestionsSeeder extends Seeder
{
    public function run()
    {
        $questions = [
            'We are unable to hire anyone with a history of convicted felony. Do you wish to continue with the application?',
            'How many years of experience do you have as a Trailer Technician?',
            'Are you looking for full or part-time work?',
            'Do you have your own basic set of tools?',
            'Do you have reliable method of transportation to get to work?',
            'Do you have a valid FL driver’s license?',
            'Are you willing to complete a criminal background check and drug screen?',
            'Have you ever repaired or replaced skins and/or aluminum rails?',
            'Do you have experience working with trailer brake systems?',
            'Do you have any experience in welding and/or fabricating?',
            'Do you have any experience working with pneumatic systems?',
        ];

        foreach ($questions as $index => $q) {
            DB::table('questions_master')->insert([
                'slug' => Str::slug(Str::limit($q, 50)),
                'question_text' => $q,
                'question_type' => $this->getTypeFromQuestion($q),
                'options' => $this->getOptionsFromQuestion($q),
                'weight_default' => 1.0,
                'is_required' => true,
                'sequence' => $index + 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function getTypeFromQuestion($q)
    {
        $lower = strtolower($q);
        if (str_contains($lower, 'yes') || str_contains($lower, 'do you') || str_contains($lower, 'are you') || str_contains($lower, 'have you')) {
            return 'boolean';
        } elseif (str_contains($lower, 'how many') || str_contains($lower, 'years')) {
            return 'number';
        } else {
            return 'text';
        }
    }

    private function getOptionsFromQuestion($q)
    {
        $type = $this->getTypeFromQuestion($q);
        if ($type === 'boolean') {
            return json_encode(['Yes', 'No']);
        } elseif ($type === 'number') {
            return json_encode(['0–1 years', '1–3 years', '3–5 years', '5+ years']);
        } else {
            return null;
        }
    }
}
