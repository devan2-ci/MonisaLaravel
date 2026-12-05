<?php

namespace Database\Seeders;

use App\Models\Student;
use App\Models\TeacherClass;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class TeacherClassStudentSeeder extends Seeder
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
                'Tidak ada kelas digital aktif. Seeder siswa dilewati.'
            );

            return;
        }

        foreach ($teacherClasses as $teacherClass) {

            $students = Student::query()
                ->where('school_id', $teacherClass->school_id)
                ->where('rombel_id', $teacherClass->rombel_id)
                ->get();

            if ($students->isEmpty()) {
                $this->command->warn(
                    "Tidak ada siswa dari sekolah kelas digital ID {$teacherClass->id}."
                );

                continue;
            }

            foreach ($students as $student) {

                $teacherClass->students()->syncWithoutDetaching([
                    $student->id => [
                        'joined_at' => now(),
                    ],
                ]);
            }
        }
    }
}
