<?php

namespace Database\Seeders;

use App\Models\TeacherClass;
use App\Models\TeacherClassQuiz;
use App\Models\TeacherClassTopic;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TeacherClassQuizSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teacherClass = TeacherClass::query()->where('is_active', true)->first();

        if (!$teacherClass) {
            $this->command->warn(
                'Tidak ada kelas digital aktif. Seeder quiz dilewati.'
            );

            return;
        }

        $topic = TeacherClassTopic::query()->where('teacher_class_id', $teacherClass->id)->where('is_active', true)->first();

        if (!$topic) {
            $this->command->warn(
                "Tidak ada topik aktif untuk kelas digital ID {$teacherClass->id}. Seeder quiz dilewati."
            );

            return;
        }

        $quiz = TeacherClassQuiz::firstOrCreate(
            [
                'teacher_class_id' => $teacherClass->id,
                'title' => 'Quiz Dasar Komputer',
            ],
            [
                'topic_id' => $topic->id,
                'description' => 'Quiz untuk menguji pemahaman dasar tentang komputer.',
                'deadline' => now()->addDays(7),
                'assign_to' => 'all',
                'total_score' => 100,
                'is_published' => false,
            ]
        );

        $quiz = TeacherClassQuiz::firstOrCreate(
            [
                'teacher_class_id' => $teacherClass->id,
                'title' => 'Quiz Dasar Komputer',
            ],
            [
                'topic_id' => $topic->id,
                'description' => 'Quiz untuk menguji pemahaman dasar tentang komputer.',
                'deadline' => now()->addDays(7),
                'assign_to' => 'all',
                'total_score' => 100,
                'is_published' => false,
            ]
        );

        // SOAL 1: PILIHAN GANDA
        $question1 = $quiz->questions()->create([
            'question' => 'Apa kepanjangan dari CPU?',
            'type' => 'multiple_choice',
            'image_path' => null,
            'order' => 1,
        ]);

        $question1->options()->createMany([
            [
                'option' => 'Central Processing Unit',
                'image_path' => null,
                'is_correct' => true,
                'order' => 1,
            ],
            [
                'option' => 'Computer Processing Unit',
                'image_path' => null,
                'is_correct' => false,
                'order' => 2,
            ],
            [
                'option' => 'Central Program Utility',
                'image_path' => null,
                'is_correct' => false,
                'order' => 3,
            ],
            [
                'option' => 'Computer Program Utility',
                'image_path' => null,
                'is_correct' => false,
                'order' => 4,
            ],
        ]);

        
        // SOAL 2: PILIHAN GANDA KOMPLEKS (PGK) tepat 2 jawaban benar
        $question2 = $quiz->questions()->create([
            'question' => 'Manakah yang termasuk perangkat input komputer? Pilih semua jawaban yang benar.',
            'type' => 'multiple_choice_complex',
            'image_path' => null,
            'order' => 2,
        ]);

        $question2->options()->createMany([
            [
                'option' => 'Keyboard',
                'image_path' => null,
                'is_correct' => true,
                'order' => 1,
            ],
            [
                'option' => 'Mouse',
                'image_path' => null,
                'is_correct' => true,
                'order' => 2,
            ],
            [
                'option' => 'Monitor',
                'image_path' => null,
                'is_correct' => false,
                'order' => 3,
            ],
            [
                'option' => 'Printer',
                'image_path' => null,
                'is_correct' => false,
                'order' => 4,
            ],
        ]);

        // SOAL 3: URAIAN tidak menggunakan kunci jawaban.
        $quiz->questions()->create([
            'question' => 'Jelaskan fungsi utama sistem operasi pada komputer.',
            'type' => 'essay',
            'image_path' => null,
            'order' => 3,
        ]);
    }
}
