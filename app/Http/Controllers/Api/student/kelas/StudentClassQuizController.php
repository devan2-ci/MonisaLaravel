<?php

namespace App\Http\Controllers\Api\student\kelas;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\TeacherClass;
use App\Models\TeacherClassQuiz;
use App\Models\TeacherClassQuizAnswer;
use App\Notifications\MonisaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class StudentClassQuizController extends Controller
{
    /**
     * Mengambil siswa yang sedang login.
     */
    private function getStudent(Request $request)
    {
        $student = $request->user()?->student;

        if (!$student) {
            abort(403, 'Akun ini bukan akun siswa.');
        }

        return $student;
    }

    /**
     * Memastikan siswa merupakan anggota kelas.
     */
    private function getStudentClass($student, int $classId)
    {
        return TeacherClass::query()
            ->where('id', $classId)
            ->whereHas('students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->firstOrFail();
    }

    /**
     * Kirim notifikasi ke parent dan teacher.
     */
    private function notifyStudentQuiz(TeacherClassQuiz $quiz, Student $student, $attempt): void
    {
        $student->loadMissing('user');
        $studentName = $student->user->name;

        // Ambil wali siswa
        $guardians = Guardian::with('user')
            ->where('student_id', $student->id)
            ->get();

        // Ambil guru kelas
        $teacherClass = $quiz->teacherClass;
        $teacherClass->loadMissing('teacher.user');
        $teacherUser = $teacherClass->teacher?->user;

        // Data context
        $context = [
            'quiz_id' => $quiz->id,
            'teacher_class_id' => $teacherClass->id,
            'student_id' => $student->id,
            'student_name' => $studentName,
            'quiz_title' => $quiz->title,
            'completed_at' => $attempt->submitted_at,
        ];

        $actor = [
            'id'   => $student->user->id,
            'name' => $studentName,
            'role' => 'student',
            'photo' => $student->user->photo ? Storage::url($student->user->photo) : null,
        ];

        // Notifikasi orang tua
        foreach ($guardians as $guardian) {
            try {
                $guardian->user->notify(new MonisaNotification([
                    'type' => 'child_quiz_completed',
                    'title' => 'Quiz Selesai',
                    'message' => "{$studentName} telah menyelesaikan quiz {$quiz->title}.",
                    'actor' => $actor,
                    'context' => $context,
                    'action' => [
                        'screen' => 'child_quiz_result',
                        'student_id' => $student->id,
                        'quiz_id' => $quiz->id,
                        'attempt_id' => $attempt->id,
                    ],
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // Notifikasi guru
        if ($teacherUser) {
            try {
                $teacherUser->notify(new MonisaNotification([
                    'type' => 'student_quiz_completed',
                    'title' => 'Quiz Selesai',
                    'message' => "{$studentName} telah menyelesaikan quiz {$quiz->title}.",
                    'actor' => $actor,
                    'context' => $context,
                    'action' => [
                        'screen' => 'student_quiz_result',
                        'student_id' => $student->id,
                        'quiz_id' => $quiz->id,
                        'attempt_id' => $attempt->id,
                    ],
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Memastikan kuis tersedia untuk siswa.
     */
    private function getStudentQuiz($student, int $classId, int $quizId) 
    {
        $this->getStudentClass($student, $classId);

        $quiz = TeacherClassQuiz::query()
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
            ->with([
                'questions.options',
            ])
            ->findOrFail($quizId);

        return $quiz;
    }

    /**
     * Daftar kuis yang tersedia untuk siswa.
     */
    public function index(Request $request, int $classId)
    {
        $student = $this->getStudent($request);

        $this->getStudentClass($student, $classId);

        $quizzes = TeacherClassQuiz::query()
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
            ->withCount('questions')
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
                    'is_published' => $quiz->is_published,
                    'questions_count' => $quiz->questions_count,
                    'attempt_id' => $attempt?->id,
                    'started_at' => $attempt?->started_at,
                    'submitted_at' => $attempt?->submitted_at,
                    'score' => $attempt?->submitted_at
                        ? $attempt->score
                        : null,
                    'status' => !$attempt
                        ? 'not_started'
                        : ($attempt->submitted_at
                            ? 'submitted'
                            : 'in_progress'),
                ];
            });

        return response()->json([
            'success' => true,
            'message' => 'Daftar kuis berhasil diambil.',
            'data' => $quizzes,
        ]);
    }

    /**
     * Detail kuis dan soal tanpa kunci jawaban.
     */
    public function show(Request $request, int $classId, int $quizId)
    {
        $student = $this->getStudent($request);

        $quiz = $this->getStudentQuiz($student, $classId, $quizId);

        $attempt = $quiz->attempts()
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        $questions = $quiz->questions->sortBy('order')->values()->map(function ($question) {
            return [
                'id' => $question->id,
                'question' => $question->question,
                'type' => $question->type,
                'image' => $question->image_path ? Storage::url($question->image_path) : null,
                'options' => $question->type === 'essay'
                    ? []
                    : $question->options->sortBy('order')->values()->map(fn ($option) => [
                        'id' => $option->id,
                        'option_text' => $option->option,
                        'image' => $option->image_path ? Storage::url($option->image_path) : null,
                    ])->values(),
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Detail kuis berhasil diambil.',
            'data' => [
                'id' => $quiz->id,
                'title' => $quiz->title,
                'description' => $quiz->description,
                'deadline' => $quiz->deadline,
                'created_at' => $quiz->created_at,
                'total_score' => $quiz->total_score,
                'questions' => $questions,
                'attempt_id' => $attempt?->id,
                'submitted_at' => $attempt?->submitted_at,
                'score' => $attempt?->submitted_at ? $attempt->score : null,
                'status' => !$attempt
                    ? 'not_started'
                    : ($attempt->submitted_at ? 'submitted' : 'in_progress'),
                // Selesai dinilai jika tidak ada lagi jawaban (uraian) tanpa skor
                'is_graded' => $attempt?->submitted_at
                    ? !$attempt->answers()->whereNull('score')->exists()
                    : false,
            ],
        ]);
    }

    /**
     * Memulai kuis.
     */
    public function start(Request $request, int $classId, int $quizId) {
        $student = $this->getStudent($request);

        $quiz = $this->getStudentQuiz(
            $student,
            $classId,
            $quizId
        );

        if ($quiz->deadline && now()->gt($quiz->deadline)) {
            return response()->json([
                'success' => false,
                'message' => 'Batas waktu kuis telah berakhir.',
            ], 422);
        }

        if ($quiz->questions->isEmpty()) {
            throw ValidationException::withMessages([
                'quiz' => ['Kuis belum memiliki soal.'],
            ]);
        }

        $existingAttempt = $quiz->attempts()
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if ($existingAttempt) {
            if ($existingAttempt->submitted_at) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kuis ini sudah dikumpulkan.',
                    'data' => [
                        'attempt_id' => $existingAttempt->id,
                        'submitted_at' => $existingAttempt->submitted_at,
                        'score' => $existingAttempt->score,
                    ],
                ], 422);
            }

            return response()->json([
                'success' => true,
                'message' => 'Kuis masih berlangsung.',
                'data' => [
                    'attempt_id' => $existingAttempt->id,
                    'started_at' => $existingAttempt->started_at,
                ],
            ]);
        }

        $attempt = $quiz->attempts()->create([
            'student_id' => $student->id,
            'started_at' => now(),
            'score' => 0,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Kuis berhasil dimulai.',
            'data' => [
                'attempt_id' => $attempt->id,
                'started_at' => $attempt->started_at,
            ],
        ], 201);
    }

    /**
     * Mengumpulkan jawaban kuis.
     */
    public function submit(Request $request, int $classId, int $quizId) 
    {
        $student = $this->getStudent($request);
        $teacherClass = $this->getStudentClass($student, $classId);

        $quiz = $this->getStudentQuiz(
            $student,
            $classId,
            $quizId
        );

        if ($quiz->deadline && now()->gt($quiz->deadline)) {
            return response()->json([
                'success' => false,
                'message' => 'Batas waktu kuis telah berakhir.',
            ], 422);
        }

        $validated = $request->validate([
            'answers' => 'required|array|min:1',
            'answers.*.question_id' => 'required|integer|distinct',
            'answers.*.selected_option_ids' => 'nullable|array',
            'answers.*.selected_option_ids.*' => 'integer|distinct',
            'answers.*.answer' => 'nullable|string',
        ]);

        $attempt = $quiz->attempts()
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if (!$attempt) {
            throw ValidationException::withMessages([
                'attempt' => ['Mulai kuis terlebih dahulu.'],
            ]);
        }

        if ($attempt->submitted_at) {
            throw ValidationException::withMessages([
                'attempt' => ['Kuis sudah dikumpulkan dan tidak dapat diubah.'],
            ]);
        }

        $questions = $quiz->questions->keyBy('id');

        // Pastikan seluruh soal yang dikirim memang milik kuis ini.
        foreach ($validated['answers'] as $answer) {
            $question = $questions->get($answer['question_id']);

            if (!$question) {
                throw ValidationException::withMessages([
                    'answers' => ['Terdapat soal yang bukan bagian dari kuis ini.'],
                ]);
            }

            $selectedIds = $answer['selected_option_ids'] ?? [];

            $validOptionIds = $question->options
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            if (array_diff($selectedIds, $validOptionIds)) {
                throw ValidationException::withMessages([
                    'answers' => ['Pilihan jawaban tidak valid.'],
                ]);
            }

            if ($question->type === 'essay' && empty($answer['answer'])) {
                throw ValidationException::withMessages([
                    'answers' => ['Jawaban uraian wajib diisi.'],
                ]);
            }
        }

        // Semua soal wajib memiliki jawaban yang dikirim.
        if (count($validated['answers']) !== $questions->count()) {
            throw ValidationException::withMessages([
                'answers' => ['Pastikan semua soal sudah dijawab.'],
            ]);
        }

        $result = DB::transaction(function () use (
            $attempt,
            $questions,
            $validated
        ) {
            $answersByQuestion = collect($validated['answers'])
                ->keyBy('question_id');

            $questionScores = $this->calculateQuestionScores(
                $questions->values()
            );

            $totalScore = 0;

            foreach ($questions as $questionId => $question) {
                $answerData = $answersByQuestion->get($questionId);

                $selectedIds = collect(
                    $answerData['selected_option_ids'] ?? []
                )->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values();

                $correctIds = $question->options
                    ->filter(fn ($option) => (bool) $option->is_correct)
                    ->pluck('id')
                    ->map(fn ($id) => (int) $id)
                    ->sort()
                    ->values();

                $maxScore = $questionScores[$questionId] ?? 0;
                $score = 0;

                if ($question->type === 'multiple_choice') {
                    if (
                        $selectedIds->count() === 1 &&
                        $selectedIds->all() === $correctIds->all()
                    ) {
                        $score = $maxScore;
                    }
                } elseif ($question->type === 'multiple_choice_complex') {
                    // Harus memilih semua jawaban benar, tanpa opsi yang salah.
                    if ($selectedIds->all() === $correctIds->all()) {
                        $score = $maxScore;
                    }
                }
                // Uraian dinilai manual oleh guru.

                TeacherClassQuizAnswer::create([
                    'attempt_id' => $attempt->id,
                    'question_id' => $question->id,
                    'selected_option_ids' => $selectedIds->all(),
                    'answer' => $answerData['answer'] ?? null,
                    'max_score' => $maxScore,
                    'score' => $question->type === 'essay' ? null : $score, // Uraian default = 0
                ]);

                $totalScore += $score;
            }

            $attempt->update([
                'score' => round($totalScore, 2),
                'submitted_at' => now(),
            ]);

            return [
                'attempt_id' => $attempt->id,
                'score' => round($totalScore, 2),
                'submitted_at' => $attempt->fresh()->submitted_at,
            ];
        });

        $attempt->refresh();

        // Kirim notifikasi ke guru dan wali
        try {
            $this->notifyStudentQuiz($quiz, $student, $attempt);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jawaban kuis berhasil dikumpulkan.',
            'data' => $result,
        ]);
    }

    /**
     * Menghitung bobot setiap soal sesuai jenis kuis.
     *
     * Aturan:
     * - PG/PGK saja: total 100 dibagi rata.
     * - PG + PGK + uraian: PG 30%, PGK 30%, uraian 40%.
     * - PG/PGK + uraian: objektif 40%, uraian 60%.
     */
    private function calculateQuestionScores($questions): array
    {
        $questions = collect($questions);

        $pg = $questions->where('type', 'multiple_choice');
        $pgk = $questions->where('type', 'multiple_choice_complex');
        $essay = $questions->where('type', 'essay');

        $hasPg = $pg->isNotEmpty();
        $hasPgk = $pgk->isNotEmpty();
        $hasEssay = $essay->isNotEmpty();

        $weights = [];

        if (!$hasEssay) {
            foreach ($questions as $question) {
                $weights[$question->id] = 100 / max($questions->count(), 1);
            }

            return $weights;
        }

        if ($hasPg && $hasPgk) {
            $groups = [
                [$pg, 30],
                [$pgk, 30],
                [$essay, 40],
            ];
        } else {
            $objective = $pg->concat($pgk);

            $groups = [
                [$objective, 40],
                [$essay, 60],
            ];
        }

        foreach ($groups as [$group, $percentage]) {
            if ($group->isEmpty()) {
                continue;
            }

            $perQuestion = $percentage / $group->count();

            foreach ($group as $question) {
                $weights[$question->id] = $perQuestion;
            }
        }

        return $weights;
    }

    /**
     * Melihat hasil kuis milik siswa yang sedang login.
     */
    public function result(Request $request, int $classId, int $quizId) 
    {
        $student = $this->getStudent($request);

        $quiz = $this->getStudentQuiz(
            $student,
            $classId,
            $quizId
        );

        $attempt = $quiz->attempts()
            ->where('student_id', $student->id)
            ->whereNotNull('submitted_at')
            ->with(['answers.question.options',])
            ->latest('id')
            ->first();

        if (!$attempt) {
            return response()->json([
                'success' => false,
                'message' => 'Hasil belum tersedia karena kuis belum dikumpulkan.',
            ], 404);
        }

        $answers = $attempt->answers->map(function ($answer) {
            return [
                'question_id' => $answer->question_id,
                'question' => $answer->question?->question,
                'type' => $answer->question?->type,
                'selected_option_ids' => $answer->selected_option_ids,
                'answer' => $answer->answer,
                'max_score' => $answer->max_score,
                'score' => $answer->score,
                'options' => $answer->question?->options
                    ->map(function ($option) {
                        return [
                            'id' => $option->id,
                            'option_text' => $option->option,
                            'is_correct' => (bool) $option->is_correct,
                        ];
                    })->values(),
            ];
        })->values();

        $hasEssay = $answers->contains('type', 'essay');
        $essayGraded = !$answers->contains(function ($answer) {
            return $answer['type'] === 'essay'
                && $answer['score'] === null;
        });

        return response()->json([
            'success' => true,
            'message' => 'Hasil kuis berhasil diambil.',
            'data' => [
                'quiz_id' => $quiz->id,
                'quiz_title' => $quiz->title,
                'attempt_id' => $attempt->id,
                'score' => $attempt->score,
                'submitted_at' => $attempt->submitted_at,
                'has_essay' => $hasEssay,
                'essay_graded' => $essayGraded,
                'answers' => $answers,
            ],
        ]);
    }
}
