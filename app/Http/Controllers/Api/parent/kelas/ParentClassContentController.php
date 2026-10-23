<?php

namespace App\Http\Controllers\Api\parent\kelas;

use App\Http\Controllers\Controller;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherClassQuiz;
use Illuminate\Http\Request;

class ParentClassContentController extends Controller
{
    private function getChild(Request $request, int $studentId)
    {
        $guardian = $request->user()?->guardian;

        if (!$guardian) {
            abort(403, 'Akun ini bukan akun orang tua/wali.');
        }

        $student = $guardian->students;

        if (!$student || (int) $student->id !== $studentId) {
            abort(404, 'Anak tidak ditemukan atau tidak terhubung dengan akun ini.');
        }

        return $student;
    }

    /**
     * mengambil tugas biasa dan kuis anak.
     */
    public function index(Request $request, int $studentId)
    {
        $student = $this->getChild($request, $studentId);

        $assignments = TeacherClassAssignment::query()
            ->where('is_published', true)
            ->whereHas('teacherClass.students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhere(function ($query) use ($student) {
                        $query->where('assign_to', 'selected')
                            ->whereHas('students', function ($students) use ($student) {
                                $students->where('students.id', $student->id);
                            });
                    });
            })
            ->with([
                'teacherClass.schoolMapel',
                'submissions' => function ($query) use ($student) {
                    $query->where('student_id', $student->id);
                },
            ])
            ->get()
            ->map(function ($assignment) {
                $submission = $assignment->submissions->first();

                return [
                    'id' => $assignment->id,
                    'content_type' => 'assignment',
                    'title' => $assignment->title,
                    'description' => $assignment->description,
                    'class_id' => $assignment->teacher_class_id,
                    'class_name' => $assignment->teacherClass?->name,
                    'subject' => $assignment->teacherClass?->schoolMapel?->name,
                    'deadline' => $assignment->deadline,
                    'max_score' => $assignment->max_score,
                    'status' => !$submission
                        ? 'not_submitted'
                        : ($submission->status === 'graded'
                            ? 'graded'
                            : 'submitted'),
                    'submitted_at' => $submission?->submitted_at,
                    'score' => $submission?->score,
                    'feedback' => $submission?->feedback,
                ];
            });

        $quizzes = TeacherClassQuiz::query()
            ->where('is_published', true)
            ->whereHas('teacherClass.students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhere(function ($query) use ($student) {
                        $query->where('assign_to', 'selected')
                            ->whereHas('students', function ($students) use ($student) {
                                $students->where('students.id', $student->id);
                            });
                    });
            })
            ->with([
                'teacherClass.schoolMapel',
                'attempts' => function ($query) use ($student) {
                    $query->where('student_id', $student->id)
                        ->latest('id');
                },
            ])
            ->get()
            ->map(function ($quiz) {
                $attempt = $quiz->attempts->first();

                return [
                    'id' => $quiz->id,
                    'content_type' => 'quiz',
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'class_id' => $quiz->teacher_class_id,
                    'class_name' => $quiz->teacherClass?->name,
                    'subject' => $quiz->teacherClass?->schoolMapel?->name,
                    'status' => !$attempt
                        ? 'not_started'
                        : ($attempt->submitted_at
                            ? 'submitted'
                            : 'in_progress'),
                    'started_at' => $attempt?->started_at,
                    'submitted_at' => $attempt?->submitted_at,
                    'score' => $attempt?->submitted_at
                        ? $attempt->score
                        : null,
                ];
            });

        $contents = $assignments
            ->concat($quizzes)
            ->sortByDesc(function ($item) {
                return $item['deadline']
                    ?? $item['submitted_at']
                    ?? $item['started_at']
                    ?? '';
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Daftar tugas dan kuis anak berhasil diambil.',
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->user?->name,
                ],
                'contents' => $contents,
            ],
        ]);
    }
}
