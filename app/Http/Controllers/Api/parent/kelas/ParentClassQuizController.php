<?php

namespace App\Http\Controllers\Api\parent\kelas;

use App\Http\Controllers\Controller;
use App\Models\TeacherClassQuiz;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ParentClassQuizController extends Controller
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

    private function getAccessibleQuiz($student, int $classId, int $quizId) 
    {
        return TeacherClassQuiz::query()
            ->where('teacher_class_id', $classId)
            ->where('is_published', true)
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhere(function ($query) use ($student) {
                        $query->where('assign_to', 'selected')
                            ->whereHas('students', function ($students) use ($student) {
                                $students->where('students.id', $student->id);
                            });
                    });
            })
            ->whereHas('teacherClass.students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->with([
                'teacherClass.schoolMapel.masterMapel',
                'questions.options',
                'attempts' => function ($query) use ($student) {
                    $query->where('student_id', $student->id)
                        ->whereNotNull('submitted_at')
                        ->with('answers.question.options')
                        ->latest('id');
                },
            ])
            ->findOrFail($quizId);
    }

    /**
     * Daftar kuis dan skor anak.
     */
    public function index(Request $request, int $studentId, int $classId) 
    {
        $student = $this->getChild($request, $studentId);

        $quizzes = TeacherClassQuiz::query()
            ->where('teacher_class_id', $classId)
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
                'attempts' => function ($query) use ($student) {
                    $query->where('student_id', $student->id)
                        ->latest('id');
                },
            ])
            ->latest()
            ->get()
            ->map(function ($quiz) {
                $attempt = $quiz->attempts->first();

                return [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'description' => $quiz->description,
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

        return response()->json([
            'success' => true,
            'message' => 'Daftar kuis anak berhasil diambil.',
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->user?->name,
                ],
                'quizzes' => $quizzes,
            ],
        ]);
    }

    /**
     * Detail kuis dan jawaban anak.
     */
    public function show(Request $request, int $studentId, int $classId, int $quizId)
    {
        $student = $this->getChild($request, $studentId);

        $quiz = $this->getAccessibleQuiz($student, $classId, $quizId);

        $attempt = $quiz->attempts->first();

        $answersByQuestion = $attempt ? $attempt->answers->keyBy('question_id') : collect();

        $photo = $student->photo ?? $student->user?->photo;

        $questions = $quiz->questions->sortBy('order')->values()->map(function ($question) use (
            $answersByQuestion,
            $attempt
        ) {
            $answer = $answersByQuestion->get($question->id);

            return [
                'id' => $question->id,
                'question' => $question->question,
                'type' => $question->type,
                'image' => $question->image_path ? Storage::url($question->image_path) : null,
                'options' => $question->type === 'essay'
                    ? []
                    : $question->options->sortBy('order')->values()->map(function ($option) use ($attempt) {
                        $data = [
                            'id' => $option->id,
                            'option_text' => $option->option,
                            'image' => $option->image_path ? Storage::url($option->image_path) : null,
                        ];

                        // Kunci jawaban hanya ditampilkan setelah dikumpulkan.
                        if ($attempt) {
                            $data['is_correct'] = (bool) $option->is_correct;
                        }

                        return $data;
                    })->values(),
                'student_answer' => $answer ? [
                    'selected_option_ids' => $answer->selected_option_ids,
                    'answer' => $answer->answer,
                    'score' => $answer->score,
                    'max_score' => $answer->max_score,
                ] : null,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Detail kuis dan pengerjaan anak berhasil diambil.',
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->user?->name,
                    'photo' => $photo ? Storage::url($photo) : null,
                ],
                'quiz' => [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'total_score' => $quiz->total_score,
                    'class_id' => $quiz->teacher_class_id,
                    'class_name' => $quiz->teacherClass?->name,
                    'subject' => $quiz->teacherClass?->schoolMapel?->masterMapel?->name,
                ],
                'attempt' => $attempt ? [
                    'id' => $attempt->id,
                    'started_at' => $attempt->started_at,
                    'submitted_at' => $attempt->submitted_at,
                    'score' => $attempt->score,
                    'status' => 'submitted',
                ] : null,
                'questions' => $questions,
            ],
        ]);
    }
}
