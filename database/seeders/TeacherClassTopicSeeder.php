<?php

namespace Database\Seeders;

use App\Models\TeacherClass;
use App\Models\TeacherClassTopic;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TeacherClassTopicSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $teacherClasses = TeacherClass::query()
            ->where('is_active', true)
            ->get();

        if ($teacherClasses->isEmpty()) {
            $this->command->warn(
                'Tidak ada kelas digital aktif. Seeder topic dilewati.'
            );

            return;
        }

        foreach ($teacherClasses as $teacherClass) {

            TeacherClassTopic::firstOrCreate(
                [
                    'teacher_class_id' => $teacherClass->id,
                    'name' => 'Menulis Puisi Inspiratif',
                ],
                [
                    'is_active' => true,
                ]
            );
        }
    }
}
