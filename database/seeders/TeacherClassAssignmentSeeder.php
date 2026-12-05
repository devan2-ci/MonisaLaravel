<?php

namespace Database\Seeders;

use App\Models\TeacherClass;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherClassTopic;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TeacherClassAssignmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teacherClasses = TeacherClass::query()->where('is_active', true)->get();

        if ($teacherClasses->isEmpty()) {
            $this->command->warn(
                'Tidak ada kelas digital aktif. Seeder tugas dilewati.'
            );

            return;
        }

        foreach ($teacherClasses as $teacherClass) {
            $topic = TeacherClassTopic::query()
                ->where('teacher_class_id', $teacherClass->id)
                ->where('is_active', true)
                ->first();

            if (!$topic) {
                $this->command->warn(
                    "Tidak ada topik untuk kelas digital ID {$teacherClass->id}. Seeder tugas dilewati."
                );

                continue;
            }

            $assignments = [
                [
                    'topic_id' => $topic->id,
                    'title' => 'Tugas Praktik 1',
                    'description' => 'Kerjakan tugas praktik sesuai materi yang telah diberikan. Unggah hasil pekerjaan dalam bentuk PDF atau dokumen.',
                    'start_at' => now(),
                    'deadline' => now()->addDays(7),
                    'max_score' => 100,
                    'assign_to' => 'all',
                    'is_published' => true,
                ],
                [
                    'topic_id' => $topic->id,
                    'title' => 'Tugas Individu Bab 1',
                    'description' => 'Buatlah rangkuman materi Bab 1 dan kumpulkan hasilnya melalui Class Digital.',
                    'start_at' => now(),
                    'deadline' => now()->addDays(14),
                    'max_score' => 100,
                    'assign_to' => 'all',
                    'is_published' => true,
                ],
            ];

            foreach ($assignments as $assignment) {
                TeacherClassAssignment::firstOrCreate(
                    [
                        'teacher_class_id' => $teacherClass->id,
                        'title' => $assignment['title'],
                    ],
                    $assignment
                );
            }
        }
    }
}
