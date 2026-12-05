<?php

namespace App\Console\Commands;

use App\Models\Guardian;
use App\Models\TeacherClassQuiz;
use App\Notifications\MonisaNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

// #[Signature('app:send-quiz-deadline-notifications')]
// #[Description('Command description')]
class SendQuizDeadlineNotifications extends Command
{
    protected $signature = 'monisa:quiz-deadline-notifications';

    protected $description = 'Mengirim notifikasi deadline kuis kepada orang tua siswa';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $quizzes = TeacherClassQuiz::query()
            ->where('is_published', true)
            ->whereNotNull('deadline')
            ->where('deadline', '<=', now())
            ->with([
                'teacherClass.students.user',
                'students.user',
                'attempts',
            ])
            ->get();

        foreach ($quizzes as $quiz) {
            $teacherClass = $quiz->teacherClass;

            if (!$teacherClass) {
                continue;
            }

            // Siswa yang menjadi target kuis
            if ($quiz->assign_to === 'selected') {
                $students = $quiz->students;
            } else {
                $students = $teacherClass->students;
            }

            foreach ($students as $student) {
                // Cek apakah siswa sudah menyelesaikan kuis
                $hasCompleted = $quiz->attempts
                    ->where('student_id', $student->id)
                    ->whereNotNull('submitted_at')
                    ->isNotEmpty();

                if ($hasCompleted) {
                    continue;
                }

                // Ambil wali siswa
                $guardian = Guardian::with('user')
                    ->where('student_id', $student->id)
                    ->first();

                $parentUser = $guardian?->user;

                if (!$parentUser) {
                    continue;
                }

                // Cegah notifikasi terkirim berulang
                $alreadyNotified = $parentUser->notifications()
                    ->where('data->type', 'child_quiz_overdue')
                    ->where('data->context->quiz_id', $quiz->id)
                    ->where('data->context->student_id', $student->id)
                    ->exists();

                if ($alreadyNotified) {
                    continue;
                }

                $studentName = $student->user?->name ?? $student->name;

                $parentUser->notify(new MonisaNotification([
                    'type' => 'child_quiz_overdue',
                    'title' => 'Deadline Kuis Terlewati',
                    'message' => "{$studentName} belum menyelesaikan kuis {$quiz->title} yang telah melewati batas waktu.",
                    'actor' => [
                        'id' => null,
                        'name' => 'MONISA',
                        'role' => 'system',
                    ],
                    'context' => [
                        'quiz_id' => $quiz->id,
                        'teacher_class_id' => $teacherClass->id,
                        'student_id' => $student->id,
                        'student_name' => $studentName,
                        'quiz_title' => $quiz->title,
                        'deadline' => $quiz->deadline,
                    ],
                    'action' => [
                        'screen' => 'child_quiz',
                        'student_id' => $student->id,
                        'quiz_id' => $quiz->id,
                    ],
                ]));

                $this->info(
                    "Notifikasi deadline kuis {$quiz->id} dikirim ke wali siswa {$student->id}."
                );
            }
        }

        $this->info('Pemeriksaan deadline kuis selesai.');

        return self::SUCCESS;
    }
}
