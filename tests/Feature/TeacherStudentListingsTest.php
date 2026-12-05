<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Schools;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TeacherStudentListingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_schedule_page_loads_and_teacher_and_student_lists_are_searchable_and_paginated(): void
    {
        $this->seed(RoleSeeder::class);

        $school = Schools::create([
            'kode_sekolah' => 'TEST0001',
            'nama' => 'Test School',
        ]);

        $adminUser = User::factory()->create();
        $adminUser->assignRole('admin');

        Admin::create([
            'name' => 'Test Admin',
            'user_id' => $adminUser->id,
            'school_id' => $school->id,
        ]);

        $this->actingAs($adminUser)
            ->get(route('teacher-schedules.index'))
            ->assertOk();

        for ($i = 1; $i <= 11; $i++) {
            $teacherUser = User::factory()->create();
            $teacherName = $i === 11 ? 'Teacher Search Target' : "Teacher {$i}";

            Teacher::create([
                'user_id' => $teacherUser->id,
                'school_id' => $school->id,
                'name' => $teacherName,
                'email' => "teacher{$i}@example.test",
                'nip' => "NIP{$i}",
                'nuptk' => "NUPTK{$i}",
                'gender' => 'l',
            ]);

            $studentUser = User::factory()->create();
            $studentName = $i === 11 ? 'Student Search Target' : "Student {$i}";

            Student::create([
                'user_id' => $studentUser->id,
                'school_id' => $school->id,
                'name' => $studentName,
                'email' => "student{$i}@example.test",
                'nis' => "NIS{$i}",
                'nisn' => "NISN{$i}",
                'gender' => 'p',
            ]);
        }

        $this->get(route('teachers.index'))
            ->assertOk()
            ->assertSee('Showing 1 to 10 of 11 entries')
            ->assertViewHas('teachers', fn ($teachers) => $teachers->total() === 11 && $teachers->perPage() === 10);

        $this->get(route('teachers.index', ['search' => 'Teacher Search Target']))
            ->assertOk()
            ->assertSee('Teacher Search Target')
            ->assertViewHas('teachers', fn ($teachers) => $teachers->total() === 1);

        $this->get(route('students.index'))
            ->assertOk()
            ->assertSee('Showing 1 to 10 of 11 entries')
            ->assertViewHas('students', fn ($students) => $students->total() === 11 && $students->perPage() === 10);

        $this->get(route('students.index', ['search' => 'Student Search Target']))
            ->assertOk()
            ->assertSee('Student Search Target')
            ->assertViewHas('students', fn ($students) => $students->total() === 1);
    }
}
