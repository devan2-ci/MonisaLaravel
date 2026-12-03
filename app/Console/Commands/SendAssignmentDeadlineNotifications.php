<?php

namespace App\Console\Commands;

use App\Models\Guardian;
use App\Models\TeacherClassAssignment;
use App\Notifications\MonisaNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// #[Signature('app:send-assignment-deadline-notifications')]
// #[Description('Command description')]
class SendAssignmentDeadlineNotifications extends Command
{
    protected $signature = 'monisa:assignment-deadline-notifications';

    protected $description = 'Mengirim notifikasi deadline tugas kepada orang tua siswa';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $assignments = TeacherClassAssignment::query()
            ->where('is_published', true)
            ->whereNotNull('deadline')
            ->where('deadline', '<=', now())
            ->with([
                'teacherClass.students.user',
                'students.user',
                'submissions',
            ])
            ->get();

        foreach ($assignments as $assignment) {
            $teacherClass = $assignment->teacherClass;

            if (!$teacherClass) {
                continue;
            }

            // Siswa yang menjadi target tugas
            if ($assignment->assign_to === 'selected') {
                $students = $assignment->students;
            } else {
                $students = $teacherClass->students;
            }

            foreach ($students as $student) {
                // Sudah mengumpulkan tugas
                $hasSubmitted = $assignment->submissions
                    ->where('student_id', $student->id)
                    ->isNotEmpty();

                if ($hasSubmitted) {
                    continue;
                }

                $guardian = Guardian::with('user')
                    ->where('student_id', $student->id)
                    ->first();

                $parentUser = $guardian?->user;

                if (!$parentUser) {
                    continue;
                }

                // Cegah notifikasi deadline terkirim berulang
                $alreadyNotified = $parentUser->notifications()
                    ->where('data->type', 'child_assignment_overdue')
                    ->where('data->context->assignment_id', $assignment->id)
                    ->where('data->context->student_id', $student->id)
                    ->exists();

                if ($alreadyNotified) {
                    continue;
                }

                $studentName = $student->user?->name ?? $student->name;

                $parentUser->notify(new MonisaNotification([
                    'type' => 'child_assignment_overdue',
                    'title' => 'Deadline Tugas Terlewati',
                    'message' => "{$studentName} belum mengumpulkan tugas {$assignment->title} yang telah melewati batas waktu.",
                    'actor' => [
                        'id' => null,
                        'name' => 'MONISA',
                        'role' => 'system',
                    ],
                    'context' => [
                        'assignment_id' => $assignment->id,
                        'teacher_class_id' => $teacherClass->id,
                        'student_id' => $student->id,
                        'student_name' => $studentName,
                        'assignment_title' => $assignment->title,
                        'deadline' => $assignment->deadline,
                    ],
                    'action' => [
                        'screen' => 'child_assignment',
                        'student_id' => $student->id,
                        'assignment_id' => $assignment->id,
                    ],
                ]));

                $this->info(
                    "Notifikasi deadline tugas {$assignment->id} dikirim ke wali siswa {$student->id}."
                );
            }
        }

        $this->info('Pemeriksaan deadline tugas selesai.');

        return self::SUCCESS;
    }
}
