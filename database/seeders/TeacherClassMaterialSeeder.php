<?php

namespace Database\Seeders;

use App\Models\TeacherClass;
use App\Models\TeacherClassMaterial;
use App\Models\TeacherClassTopic;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TeacherClassMaterialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teacherClasses = TeacherClass::query()->where('is_active', true)->get();

        if ($teacherClasses->isEmpty()) {
            $this->command->warn(
                'Tidak ada kelas digital aktif. Seeder materi dilewati.'
            );

            return;
        }

        foreach ($teacherClasses as $teacherClass) {
            $topic = TeacherClassTopic::where(
                'teacher_class_id',
                $teacherClass->id
            )
                ->where('name', 'Menulis Puisi Inspiratif')
                ->first();

            if (!$topic) {
                $this->command->warn(
                    "Topic tidak ditemukan untuk kelas digital ID {$teacherClass->id}. Seeder materi dilewati."
                );

                continue;
            }

            $materials = [
                [
                    'title' => 'Pengenalan Materi',
                    'description' => 'Materi pengantar pembelajaran pada kelas digital.',
                    'is_published' => true,
                ],
                [
                    'title' => 'Materi Pembelajaran Bab 1',
                    'description' => 'Materi pembelajaran untuk pertemuan pertama.',
                    'is_published' => true,
                ],
            ];

            foreach ($materials as $material) {
                TeacherClassMaterial::firstOrCreate(
                    [
                        'teacher_class_id' => $teacherClass->id,
                        'topic_id' => $topic->id,
                        'title' => $material['title'],
                    ],
                    $material
                );
            }
        }
    }
}
