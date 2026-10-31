<?php

namespace App\Http\Controllers\Api\teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherClass;
use App\Models\TeacherClassQuiz;
use App\Models\TeacherClassQuizAttempt;
use App\Models\TeacherClassQuizOption;
use App\Models\TeacherClassQuizQuestion;
use App\Models\TeacherClassTopic;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class TeacherClassQuizController extends Controller
{
    /**
     * Cek kelas merupakan milik guru yang login.
     */
    private function getTeacherClass(Request $request, int $classId)
    {
        $teacher = $request->user()->teacher;

        if (!$teacher) {
            abort(response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun guru.',
            ], 403));
        }

        $teacherClass = TeacherClass::query()->where('id', $classId)->where('teacher_id', $teacher->id)->first();

        if (!$teacherClass) {
            abort(response()->json([
                'success' => false,
                'message' => 'Kelas tidak ditemukan atau bukan milik Anda.',
            ], 404));
        }

        return $teacherClass;
    }

    /**
     * Daftar siswa yang tergabung dalam kelas digital (untuk form "Tugaskan untuk: Pilih siswa")
     */
    public function getStudents(Request $request, int $classId)
    {
        $teacher = $request->user()->teacher;

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun guru.',
            ], 403);
        }

        $teacherClass = TeacherClass::where('id', $classId)->where('teacher_id', $teacher->id)->first();

        if (!$teacherClass) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        $students = $teacherClass->students()->with('user')->get()
            ->map(function ($student) {
                return [
                    'id' => $student->id,
                    'name' => $student->user?->name,
                    'nis' => $student->nis,
                    'nisn' => $student->nisn,
                ];
            })
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar siswa.',
            'data' => $students,
        ]);
    }

    /**
     * Cek topik merupakan bagian dari kelas digital.
     */
    private function getTopic(TeacherClass $teacherClass, int $topicId)
    {
        $topic = TeacherClassTopic::where('id', $topicId)->where('teacher_class_id', $teacherClass->id)->first();

        if (!$topic) {
            abort(response()->json([
                'success' => false,
                'message' => 'Bab tidak ditemukan atau bukan bagian dari kelas ini.',
            ], 404));
        }

        return $topic;
    }

    /**
     * Cek kuis merupakan bagian dari kelas digital.
     */
    private function getQuiz(TeacherClass $teacherClass, int $quizId)
    {
        $quiz = $teacherClass->quizzes()->find($quizId);

        if (!$quiz) {
            abort(response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan.',
            ], 404));
        }

        return $quiz;
    }

    /**
     * Memvalidasi jumlah pilihan dan kunci jawaban.
     */
    private function validateQuestionPayload(array $questions): void
    {
        foreach ($questions as $questionIndex => $question) {
            $type = $question['type'] ?? null;
            $options = $question['options'] ?? [];

            if (!is_array($options)) {
                throw ValidationException::withMessages([
                    "questions.$questionIndex.options" =>
                        'Pilihan jawaban harus berbentuk array.',
                ]);
            }

            // Soal uraian tidak membutuhkan pilihan jawaban.
            if ($type === 'essay') {
                continue;
            }

            if (count($options) < 2) {
                throw ValidationException::withMessages([
                    "questions.$questionIndex.options" => 'Soal pilihan ganda harus memiliki minimal 2 pilihan.',
                ]);
            }

            $correctCount = collect($options)
                ->filter(fn ($option) =>
                    filter_var(
                        $option['is_correct'] ?? false,
                        FILTER_VALIDATE_BOOLEAN
                    )
                )
                ->count();

            if ($type === 'multiple_choice' && $correctCount !== 1) 
            {
                throw ValidationException::withMessages([
                    "questions.$questionIndex.options" => 'Soal PG harus memiliki tepat 1 jawaban benar.',
                ]);
            }

            if ($type === 'multiple_choice_complex' && $correctCount < 1) 
            {
                throw ValidationException::withMessages([
                    "questions.$questionIndex.options" => 'Soal PGK harus memiliki minimal 1 jawaban benar.',
                ]);
            }
        }
    }

    /**
     * Sinkronkan soal dan pilihan jawaban kuis.
     */
    private function syncQuestions(Request $request, TeacherClassQuiz $quiz, array $questions, array &$storedPaths, array &$oldPaths): void 
    {
        $existingQuestions = $quiz->questions()->with('options')->get()->keyBy('id');

        $keptQuestionIds = [];

        foreach ($questions as $questionIndex => $questionData) {
            $questionId = $questionData['id'] ?? null;

            if ($questionId) {
                $question = $existingQuestions->get($questionId);

                if (!$question) {
                    throw ValidationException::withMessages([
                        "questions.$questionIndex.id" => 'Soal tidak ditemukan pada kuis ini.',
                    ]);
                }

                $keptQuestionIds[] = $question->id;
            } else {
                $question = new TeacherClassQuizQuestion();
                $question->quiz_id = $quiz->id;
            }

            // Perbarui teks, tipe, dan urutan soal.
            $question->question = $questionData['question'];
            $question->type = $questionData['type'];
            $question->order = $questionData['order'] ?? $questionIndex;
            $question->save();

            // Kelola gambar soal.
            $newQuestionImage = $request->file(
                "questions.$questionIndex.image"
            );

            if ($newQuestionImage) {
                if ($question->image_path) {
                    $oldPaths[] = $question->image_path;
                }

                $path = $newQuestionImage->store(
                    "teacher-class-quizzes/{$quiz->id}/questions",
                    'public'
                );

                $storedPaths[] = $path;
                $question->image_path = $path;
                $question->save();
            } elseif (
                filter_var(
                    $questionData['remove_image'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                )
                && $question->image_path
            ) {
                $oldPaths[] = $question->image_path;
                $question->image_path = null;
                $question->save();
            }

            $existingOptions = $question->options()->get()->keyBy('id');

            $keptOptionIds = [];

            // Soal uraian tidak menggunakan pilihan jawaban.
            if ($question->type === 'essay') {
                foreach ($existingOptions as $existingOption) {
                    if ($existingOption->image_path) {
                        $oldPaths[] = $existingOption->image_path;
                    }

                    $existingOption->delete();
                }

                continue;
            }

            $options = $questionData['options'] ?? [];

            foreach ($options as $optionIndex => $optionData) {
                $optionId = $optionData['id'] ?? null;

                if ($optionId) {
                    $option = $existingOptions->get($optionId);

                    if (!$option) {
                        throw ValidationException::withMessages([
                            "questions.$questionIndex.options.$optionIndex.id" => 'Pilihan jawaban tidak ditemukan pada soal ini.',
                        ]);
                    }

                    $keptOptionIds[] = $option->id;
                } else {
                    $option = new TeacherClassQuizOption();
                    $option->question_id = $question->id;
                }

                $option->option = $optionData['option'];
                $option->is_correct = filter_var(
                    $optionData['is_correct'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                );
                $option->order = $optionData['order'] ?? $optionIndex;
                $option->save();

                // Kelola gambar pilihan jawaban.
                $newOptionImage = $request->file(
                    "questions.$questionIndex.options.$optionIndex.image"
                );

                if ($newOptionImage) {
                    if ($option->image_path) {
                        $oldPaths[] = $option->image_path;
                    }

                    $path = $newOptionImage->store(
                        "teacher-class-quizzes/{$quiz->id}/options",
                        'public'
                    );

                    $storedPaths[] = $path;
                    $option->image_path = $path;
                    $option->save();
                } elseif (
                    filter_var(
                        $optionData['remove_image'] ?? false,
                        FILTER_VALIDATE_BOOLEAN
                    )
                    && $option->image_path
                ) {
                    $oldPaths[] = $option->image_path;
                    $option->image_path = null;
                    $option->save();
                }
            }

            // Hapus pilihan lama yang tidak dikirim lagi.
            foreach ($existingOptions as $existingOption) {
                if (!in_array($existingOption->id, $keptOptionIds)) {
                    if ($existingOption->image_path) {
                        $oldPaths[] = $existingOption->image_path;
                    }

                    $existingOption->delete();
                }
            }
        }

        // Hapus soal lama yang tidak dikirim lagi.
        foreach ($existingQuestions as $existingQuestion) {
            if (!in_array($existingQuestion->id, $keptQuestionIds)) {
                foreach ($existingQuestion->options as $option) {
                    if ($option->image_path) {
                        $oldPaths[] = $option->image_path;
                    }

                    $option->delete();
                }

                if ($existingQuestion->image_path) {
                    $oldPaths[] = $existingQuestion->image_path;
                }

                $existingQuestion->delete();
            }
        }
    }

    /**
     * Format gambar.
     */
    private function formatImage(?string $path)
    {
        return $path ? Storage::url($path) : null;
    }

    /**
     * Format opsi jawaban.
     */
    private function formatOptions($options)
    {
        return $options->map(function ($option) {
            return [
                'id' => $option->id,
                'option' => $option->option,
                'image' => $this->formatImage($option->image_path),
                'is_correct' => (bool) $option->is_correct,
                'order' => $option->order,
            ];
        })->values();
    }

    /**
     * Format soal.
     */
    private function formatQuestion($question)
    {
        return [
            'id' => $question->id,
            'question' => $question->question,
            'type' => $question->type,
            'image' => $this->formatImage($question->image_path),
            'order' => $question->order,
            'options' => $question->type === 'essay' ? [] : $this->formatOptions($question->options),
        ];
    }

    /**
     * Format daftar siswa.
     */
    private function formatStudents($students)
    {
        return collect($students)->map(function ($student) {
            return [
                'id' => $student->id,
                'name' => $student->user?->name,
                'nis' => $student->nis,
                'nisn' => $student->nisn,
            ];
        })->values();
    }

    /**
     * Seluruh siswa yang tergabung di kelas digital.
     */
    private function getClassStudents(TeacherClass $teacherClass)
    {
        return $teacherClass->students()->with('user')->get();
    }

     /**
     * Format kuis.
     */
    private function formatQuiz($quiz, $classStudents = null)
    {
        $students = ($quiz->assign_to === 'all' && $classStudents !== null)
        ? $classStudents : ($quiz->students ?? collect());
        return [
            'id' => $quiz->id,
            'teacher_class_id' => $quiz->teacher_class_id,
            'topic' => $quiz->topic
                ? [
                    'id' => $quiz->topic->id,
                    'name' => $quiz->topic->name,
                ] : null,
            'title' => $quiz->title,
            'description' => $quiz->description,
            'deadline' => $quiz->deadline,
            'assign_to' => $quiz->assign_to,
            'total_score' => $quiz->total_score,
            'is_published' => (bool) $quiz->is_published,
            'created_at' => $quiz->created_at,
            'updated_at' => $quiz->updated_at,
            'question_count' => $quiz->questions->count(),
            'questions' => $quiz->questions
                ->map(fn ($question) => $this->formatQuestion($question))
                ->values(),
            'students' => $this->formatStudents($students),
        ];
    }

    /**
     * Validasi soal dan opsi jawaban.
     */
    private function validateQuestions(array $questions)
    {
        foreach ($questions as $index => $question) {
            if ($question['type'] === 'essay') {
                continue;
            }

            $options = $question['options'] ?? [];

            if (count($options) < 2) {
                return response()->json([
                    'success' => false,
                    'message' => 'Soal pilihan ganda harus memiliki minimal dua opsi.',
                    'data' => [
                        'question_index' => $index,
                    ],
                ], 422);
            }

            $correctCount = collect($options)
                ->filter(fn ($option) => filter_var(
                    $option['is_correct'] ?? false,
                    FILTER_VALIDATE_BOOLEAN
                ))
                ->count();

            if ($question['type'] === 'multiple_choice' && $correctCount !== 1) 
            {
                return response()->json([
                    'success' => false,
                    'message' => 'Soal PG harus memiliki tepat satu jawaban benar.',
                    'data' => ['question_index' => $index,],
                ], 422);
            }

            if ($question['type'] === 'multiple_choice_complex' && $correctCount < 1) 
            {
                return response()->json([
                    'success' => false,
                    'message' => 'Soal PGK harus memiliki minimal satu jawaban benar.',
                    'data' => ['question_index' => $index,],
                ], 422);
            }
        }

        return null;
    }

    /**
     * Menyimpan soal dan opsi jawaban.
     */
    private function storeQuestions(Request $request, TeacherClassQuiz $quiz, array $questions, array &$storedPaths) 
    {
        foreach ($questions as $index => $questionData) {
            $questionImage = null;

            if ($request->hasFile("questions.{$index}.image")) {
                $questionImage = $request->file(
                    "questions.{$index}.image"
                )->store(
                    "teacher-class-quizzes/{$quiz->id}/questions",
                    'public'
                );

                $storedPaths[] = $questionImage;
            }

            $question = $quiz->questions()->create([
                'question' => $questionData['question'],
                'type' => $questionData['type'],
                'image_path' => $questionImage,
                'order' => $index + 1,
            ]);

            if ($questionData['type'] === 'essay') {
                continue;
            }

            foreach ($questionData['options'] as $optionIndex => $optionData) {
                $optionImage = null;

                if ($request->hasFile("questions.{$index}.options.{$optionIndex}.image")) 
                {
                    $optionImage = $request->file(
                        "questions.{$index}.options.{$optionIndex}.image"
                    )->store(
                        "teacher-class-quizzes/{$quiz->id}/options",
                        'public'
                    );

                    $storedPaths[] = $optionImage;
                }

                $question->options()->create([
                    'option' => $optionData['option'],
                    'image_path' => $optionImage,
                    'is_correct' => filter_var($optionData['is_correct'], FILTER_VALIDATE_BOOLEAN),
                    'order' => $optionIndex + 1,
                ]);
            }
        }
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, int $classId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);

        $quizzes = $teacherClass->quizzes()
            ->with(['topic', 'questions.options', 'students.user'])
            ->withCount('attempts')
            ->latest()
            ->get();

        $classStudents = $this->getClassStudents($teacherClass);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar kuis.',
            'data' => [
                'teacher_class' => [
                    'id' => $teacherClass->id,
                    'name' => $teacherClass->name,
                ],
                'quizzes' => $quizzes->map(function ($quiz) use ($classStudents) {
                    $data = $this->formatQuiz($quiz, $classStudents);
                    $data['attempt_count'] = $quiz->attempts_count;

                    return $data;
                })->values(),
            ],
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request, int $classId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);

        $validated = $request->validate([
            'topic_id' => 'nullable|integer|exists:teacher_class_topics,id',
            'title' => 'nullable|string|max:255',
            'description' => 'nullable|string',
            'deadline' => 'nullable|date',
            'assign_to' => 'nullable|in:all,selected',
            'student_ids' => 'required_if:assign_to,selected|array|min:1',
            'student_ids.*' => 'integer|distinct|exists:students,id',
            'questions' => 'sometimes|array',
            'questions.*.question' => 'required|string',
            'questions.*.type' => 'required|in:multiple_choice,multiple_choice_complex,essay',
            'questions.*.image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'questions.*.options' => 'sometimes|array',
            'questions.*.options.*.option' => 'required|string',
            'questions.*.options.*.image' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
            'questions.*.options.*.is_correct' => 'required|boolean',
        ]);

        if (!empty($validated['topic_id'])) {
            $this->getTopic($teacherClass, $validated['topic_id']);
        }

        $questions = $validated['questions'] ?? [];

        $questionError = $this->validateQuestions($questions);

        if ($questionError) {
            return $questionError;
        }

        $studentIds = [];

        if (($validated['assign_to'] ?? null) === 'all') {
            $studentIds = $teacherClass->students()->pluck('students.id')->toArray();
        } elseif (($validated['assign_to'] ?? null) === 'selected') {
            $studentIds = $validated['student_ids'];

            $validStudentIds = $teacherClass->students()
                ->whereIn('students.id', $studentIds)
                ->pluck('students.id')
                ->toArray();

            if (count($validStudentIds) !== count($studentIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat siswa yang bukan anggota kelas digital ini.',
                ], 422);
            }
        }

        $classStudents = $this->getClassStudents($teacherClass);
        $storedPaths = [];

        try {
            $quiz = $teacherClass->quizzes()->create([
                'topic_id' => $validated['topic_id'] ?? null,
                'title' => $validated['title'] ?? null,
                'description' => $validated['description'] ?? null,
                'deadline' => $validated['deadline'] ?? null,
                'assign_to' => $validated['assign_to'] ?? null,
                'total_score' => 100,
                'is_published' => false,
            ]);

            if (($validated['assign_to'] ?? null) !== null) {
                $quiz->students()->sync($studentIds);
            }

            $this->storeQuestions($request, $quiz, $questions, $storedPaths);

        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPaths);

            throw $e;
        }

        $quiz->load('topic', 'questions.options', 'students.user');

        return response()->json([
            'success' => true,
            'message' => 'Kuis berhasil disimpan sebagai draft.',
            'data' => $this->formatQuiz($quiz, $classStudents),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $classId, int $quizId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);
        $classStudents = $this->getClassStudents($teacherClass);

        $quiz = $this->getQuiz($teacherClass, $quizId);

        $quiz->load('topic', 'questions.options', 'students.user');

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail kuis.',
            'data' => $this->formatQuiz($quiz, $classStudents),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $classId, int $quizId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);

        $quiz = $teacherClass->quizzes()->find($quizId);

        if (!$quiz) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan.',
            ], 404);
        }

        // Kunci perubahan jika sudah ada siswa yang mulai mengerjakan.
        if ($quiz->attempts()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak dapat diubah karena sudah ada siswa yang mulai mengerjakan.',
            ], 422);
        }

        $validated = $request->validate([
            'topic_id' => 'sometimes|nullable|integer',
            'title' => 'sometimes|nullable|string|max:255',
            'description' => 'sometimes|nullable|string',
            'deadline' => 'sometimes|nullable|date',
            'assign_to' => 'sometimes|nullable|in:all,selected',
            'student_ids' => 'required_if:assign_to,selected|array|min:1',
            'student_ids.*' => 'integer|distinct|exists:students,id',

            'questions' => 'sometimes|array|min:1',
            'questions.*.id' => 'sometimes|nullable|integer',
            'questions.*.question' => 'required_with:questions|string',
            'questions.*.type' => 'required_with:questions|in:multiple_choice,multiple_choice_complex,essay',
            'questions.*.image' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'questions.*.remove_image' => 'sometimes|boolean',
            'questions.*.order' => 'sometimes|integer|min:0',

            'questions.*.options' => 'sometimes|array',
            'questions.*.options.*.id' => 'sometimes|nullable|integer',
            'questions.*.options.*.option' => 'required_with:questions.*.options|string',
            'questions.*.options.*.is_correct' => 'sometimes|boolean',
            'questions.*.options.*.image' => 'sometimes|nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'questions.*.options.*.remove_image' => 'sometimes|boolean',
            'questions.*.options.*.order' => 'sometimes|integer|min:0',
        ]);

        // Validasi bahwa topik benar-benar milik kelas ini.
        if (array_key_exists('topic_id', $validated) && $validated['topic_id'] !== null) 
        {
            $topic = TeacherClassTopic::query()->where('id', $validated['topic_id'])->where('teacher_class_id', $teacherClass->id)->first();

            if (!$topic) {
                return response()->json([
                    'success' => false,
                    'message' => 'Topik tidak ditemukan atau bukan bagian dari kelas ini.',
                ], 404);
            }
        }

        // Validasi struktur soal dan kunci jawaban.
        if (array_key_exists('questions', $validated)) {
            $this->validateQuestionPayload($validated['questions']);
        }

        // Pastikan siswa yang dipilih memang anggota kelas ini.
        if (($validated['assign_to'] ?? null) === 'selected' && isset($validated['student_ids'])) 
        {
            $classStudentIds = $teacherClass->students()->pluck('students.id')->map(fn ($id) => (int) $id)->all();

            $invalidStudentIds = array_diff(
                array_map('intval', $validated['student_ids']),
                $classStudentIds
            );

            if (!empty($invalidStudentIds)) {
                return response()->json([
                    'success' => false,
                    'message' => 'Terdapat siswa yang bukan anggota kelas ini.',
                ], 422);
            }
        }

        $classStudents = $this->getClassStudents($teacherClass);
        $storedPaths = [];
        $oldPaths = [];

        try {
            DB::transaction(function () use (
                $quiz,
                $teacherClass,
                $validated,
                $request,
                &$storedPaths,
                &$oldPaths
            ) {
                // Periksa ulang di dalam transaksi untuk mengurangi risiko kuis mulai dikerjakan saat proses edit berlangsung.
                $lockedQuiz = TeacherClassQuiz::query()->whereKey($quiz->id)->lockForUpdate()->firstOrFail();

                if ($lockedQuiz->attempts()->exists()) {
                    throw ValidationException::withMessages([
                        'quiz' => 'Kuis tidak dapat diubah karena sudah ada siswa yang mulai mengerjakan.',
                    ]);
                }

                // Perbarui informasi utama kuis.
                $lockedQuiz->update([
                    'topic_id' => array_key_exists('topic_id', $validated) ? $validated['topic_id'] : $lockedQuiz->topic_id,
                    'title' => array_key_exists('title', $validated) ? $validated['title'] : $lockedQuiz->title,
                    'description' => array_key_exists('description', $validated) ? $validated['description'] : $lockedQuiz->description,
                    'deadline' => array_key_exists('deadline', $validated) ? $validated['deadline'] : $lockedQuiz->deadline,
                    'assign_to' => array_key_exists('assign_to', $validated) ? $validated['assign_to'] : $lockedQuiz->assign_to,
                ]);

                // Perbarui daftar siswa yang mendapat kuis.
                if (array_key_exists('assign_to', $validated)) {
                    if ($validated['assign_to'] === 'all') {
                        $studentIds = $teacherClass->students()->pluck('students.id')->all();
                    } elseif ($validated['assign_to'] === 'selected') {
                        $studentIds = $validated['student_ids'];
                    } else {
                        $studentIds = [];
                    }
                    $lockedQuiz->students()->sync($studentIds);
                }

                // Jika field questions dikirim, sinkronkan seluruh soal. Jika tidak dikirim, soal lama tidak disentuh.
                if (array_key_exists('questions', $validated)) {
                    $this->syncQuestions(
                        $request,
                        $lockedQuiz,
                        $validated['questions'],
                        $storedPaths,
                        $oldPaths
                    );
                }
            });
        } catch (\Throwable $e) {
            // Bersihkan file baru jika transaksi gagal.
            if (!empty($storedPaths)) {
                Storage::disk('public')->delete($storedPaths);
            }

            throw $e;
        }

        // Hapus file lama hanya setelah update berhasil.
        if (!empty($oldPaths)) {
            Storage::disk('public')->delete(
                array_values(array_unique($oldPaths))
            );
        }

        $quiz->refresh()->load(['topic', 'questions.options', 'students.user',])->loadCount('attempts');

        return response()->json([
            'success' => true,
            'message' => 'Kuis berhasil diperbarui.',
            'data' => $this->formatQuiz($quiz, $classStudents),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $classId, int $quizId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);

        $quiz = $this->getQuiz($teacherClass, $quizId);

        if ($quiz->attempts()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak dapat dihapus karena sudah memiliki pengerjaan siswa.',
            ], 422);
        }

        $quiz->load('questions.options');

        foreach ($quiz->questions as $question) {
            if (!empty($question->image_path)) {
                Storage::disk('public')->delete($question->image_path);
            }

            foreach ($question->options as $option) {
                if (!empty($option->image_path)) {
                    Storage::disk('public')->delete($option->image_path);
                }
            }
        }

        $quiz->students()->detach();

        $quiz->delete();

        return response()->json([
            'success' => true,
            'message' => 'Kuis berhasil dihapus.',
        ]);
    }

    /**
     * Publish kuis.
     */
    public function publish(Request $request, int $classId, int $quizId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);
        $classStudents = $this->getClassStudents($teacherClass);

        $quiz = $this->getQuiz($teacherClass, $quizId);

        $quiz->load('questions.options');

        if (blank($quiz->title) || blank($quiz->description) || !$quiz->deadline || !$quiz->assign_to) 
        {
            return response()->json([
                'success' => false,
                'message' => 'Lengkapi judul, deskripsi, deadline, dan tujuan penugasan sebelum memublikasikan kuis.',
            ], 422);
        }

        if ($quiz->deadline->isPast()) {
            return response()->json([
                'success' => false,
                'message' => 'Deadline kuis harus berada di masa depan.',
            ], 422);
        }

        if ($quiz->questions->isEmpty()) {
            return response()->json([
                'success' => false,
                'message' => 'Tambahkan minimal satu soal sebelum memublikasikan kuis.',
            ], 422);
        }

        foreach ($quiz->questions as $question) {
            if ($question->type === 'essay') {
                continue;
            }

            $correctCount = $question->options->where('is_correct', true)->count();

            if ($question->options->count() < 2) {
                return response()->json([
                    'success' => false,
                    'message' => "Soal ID {$question->id} harus memiliki minimal dua opsi.",
                ], 422);
            }

            if ($question->type === 'multiple_choice' && $correctCount !== 1) 
            {
                return response()->json([
                    'success' => false,
                    'message' => "Soal PG ID {$question->id} harus memiliki tepat satu jawaban benar.",
                ], 422);
            }

            if ($question->type === 'multiple_choice_complex' && $correctCount < 1) 
            {
                return response()->json([
                    'success' => false,
                    'message' => "Soal PGK ID {$question->id} harus memiliki minimal satu jawaban benar.",
                ], 422);
            }
        }

        if ($quiz->assign_to === 'selected' && $quiz->students()->count() === 0) 
        {
            return response()->json([
                'success' => false,
                'message' => 'Pilih minimal satu siswa untuk kuis ini.',
            ], 422);
        }

        $quiz->update([
            'is_published' => true,
        ]);

        $quiz->load('topic', 'questions.options', 'students.user');

        return response()->json([
            'success' => true,
            'message' => 'Kuis berhasil dipublikasikan.',
            'data' => $this->formatQuiz($quiz, $classStudents),
        ]);
    }

    /**
     * Menghitung nilai akhir kuis berdasarkan jenis soal.
     */
    private function calculateAttemptScore(TeacherClassQuizAttempt $attempt): float 
    {
        $attempt->loadMissing([
            'quiz.questions.options',
            'answers.question.options',
        ]);

        $questions = $attempt->quiz->questions;
        $answers = $attempt->answers->keyBy('question_id');

        if ($questions->isEmpty()) {
            $attempt->update(['score' => 0]);

            return 0;
        }

        $pgQuestions = $questions->where('type', 'multiple_choice');
        $pgkQuestions = $questions->where('type', 'multiple_choice_complex');
        $essayQuestions = $questions->where('type', 'essay');

        $hasPG = $pgQuestions->isNotEmpty();
        $hasPGK = $pgkQuestions->isNotEmpty();
        $hasEssay = $essayQuestions->isNotEmpty();

        $hasAllTypes = $hasPG && $hasPGK && $hasEssay;

        if ($hasAllTypes) {
            $weights = [
                'multiple_choice' => 30,
                'multiple_choice_complex' => 30,
                'essay' => 40,
            ];
        } elseif ($hasEssay && ($hasPG || $hasPGK)) {
            $weights = [
                'multiple_choice' => $hasPG ? 40 : 0,
                'multiple_choice_complex' => $hasPGK ? 40 : 0,
                'essay' => 60,
            ];
        } else {
            // Hanya PG, PGK, atau kombinasi PG dan PGK.
            $weights = [
                'multiple_choice' => $hasPG ? 100 : 0,
                'multiple_choice_complex' => $hasPGK ? 100 : 0,
                'essay' => 0,
            ];
        }

        $totalScore = 0;

        foreach ($questions as $question) {
            $type = $question->type;
            $answer = $answers->get($question->id);

            if (!$answer) {
                continue;
            }

            $typeQuestions = $questions->where('type', $type);
            $questionCount = $typeQuestions->count();

            if ($questionCount === 0) {
                continue;
            }

            $weight = $weights[$type] ?? 0;
            $maxScore = $weight / $questionCount;

            $answer->max_score = round($maxScore, 2);

            if ($type === 'essay') {
                // Nilai esai diinput oleh guru.
                $answer->score = min(
                    max((float) $answer->score, 0),
                    $maxScore
                );
            } else {
                // PG/PGK sudah dikoreksi otomatis saat siswa submit.
                $answer->score = min(
                    max((float) $answer->score, 0),
                    $maxScore
                );
            }

            $answer->save();

            $totalScore += (float) $answer->score;
        }

        $totalScore = round(min($totalScore, 100), 2);

        $attempt->update([
            'score' => $totalScore,
        ]);

        return $totalScore;
    }

    /**
     * Guru memberi nilai pada jawaban esai siswa.
     */
    public function gradeEssay(Request $request, int $classId, int $quizId, int $attemptId, int $answerId) 
    {
        $validated = $request->validate([
            'score' => 'required|numeric|min:0',
        ]);

        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $quiz = $teacherClass->quizzes()
            ->with('questions.options')
            ->find($quizId);

        if (!$quiz) {
            return response()->json([
                'success' => false,
                'message' => 'Kuis tidak ditemukan.',
            ], 404);
        }

        $attempt = TeacherClassQuizAttempt::query()
            ->where('quiz_id', $quiz->id)
            ->whereKey($attemptId)
            ->with(['answers.question.options'])
            ->first();

        if (!$attempt) {
            return response()->json([
                'success' => false,
                'message' => 'Pengerjaan siswa tidak ditemukan.',
            ], 404);
        }

        $answer = $attempt->answers->firstWhere('id', $answerId);

        if (!$answer || !$answer->question ||
            $answer->question->type !== 'essay') {
            return response()->json([
                'success' => false,
                'message' => 'Jawaban esai tidak ditemukan.',
            ], 404);
        }

        return DB::transaction(function () use ($attempt, $answer, $validated) 
        {
            $score = (float) $validated['score'];

            // Hitung batas nilai esai berdasarkan bobot dan jumlah soal.
            $questions = $attempt->quiz()->with('questions')->first()->questions;

            $pgCount = $questions->where('type', 'multiple_choice')->count();

            $pgkCount = $questions->where('type', 'multiple_choice_complex')->count();

            $essayCount = $questions->where('type', 'essay')->count();

            $hasAllTypes = $pgCount > 0 && $pgkCount > 0 && $essayCount > 0;

            if ($hasAllTypes) {
                $essayWeight = 40;
            } elseif ($essayCount > 0 && ($pgCount > 0 || $pgkCount > 0)) {
                $essayWeight = 60;
            } else {
                $essayWeight = 100;
            }

            $maxEssayScore = $essayWeight / max($essayCount, 1);

            if ($score > $maxEssayScore) {
                return response()->json([
                    'success' => false,
                    'message' => 'Nilai melebihi nilai maksimal soal esai.',
                    'max_score' => round($maxEssayScore, 2),
                ], 422);
            }

            $answer->update([
                'max_score' => round($maxEssayScore, 2),
                'score' => $score,
            ]);

            $finalScore = $this->calculateAttemptScore($attempt);

            return response()->json([
                'success' => true,
                'message' => 'Nilai esai berhasil disimpan.',
                'data' => [
                    'attempt_id' => $attempt->id,
                    'answer_id' => $answer->id,
                    'essay_score' => $answer->score,
                    'essay_max_score' => $answer->max_score,
                    'final_score' => $finalScore,
                ],
            ]);
        });
    }

    /**
     * Ambil id pilihan yang dipilih siswa pada satu jawaban.
     */
    private function selectedOptionIds($answer): array
    {
        $ids = $answer->selected_option_ids ?? null;

        if (is_string($ids)) {
            $ids = json_decode($ids, true);
        }

        if (is_array($ids)) {
            return array_map('intval', $ids);
        }

        if (!empty($answer->option_id)) {
            return [(int) $answer->option_id];
        }

        return [];
    }

    /**
     * Daftar pengerjaan siswa pada satu kuis.
     */
    public function attempts(Request $request, int $classId, int $quizId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);
        $quiz = $this->getQuiz($teacherClass, $quizId);

        $attempts = $quiz->attempts()
            ->with('student.user')
            ->latest('submitted_at')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil pengerjaan siswa.',
            'data' => [
                'quiz' => [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'max_score' => $quiz->total_score,
                ],
                'submissions' => $attempts->map(fn ($attempt) => [
                    'id' => $attempt->id,
                    'student_id' => $attempt->student_id,
                    'student_name' => $attempt->student?->user?->name,
                    'submitted_at' => $attempt->submitted_at ?? $attempt->created_at,
                    'status' => $attempt->status ?? 'submitted',
                    'score' => $attempt->score,
                    'feedback' => null,
                    'files' => [],
                ])->values(),
            ],
        ]);
    }

    /**
     * Detail satu pengerjaan: soal, jawaban siswa, dan poin per soal.
     */
    public function showAttempt(Request $request, int $classId, int $quizId, int $attemptId)
    {
        $teacherClass = $this->getTeacherClass($request, $classId);
        $quiz = $this->getQuiz($teacherClass, $quizId);

        $attempt = $quiz->attempts()
            ->with(['student.user', 'answers'])
            ->find($attemptId);

        if (!$attempt) {
            return response()->json([
                'success' => false,
                'message' => 'Pengerjaan siswa tidak ditemukan.',
            ], 404);
        }

        $quiz->load('questions.options');
        $answers = $attempt->answers->keyBy('question_id');

        $questions = $quiz->questions->sortBy('order')->values()->map(function ($question) use ($answers) {
            $answer = $answers->get($question->id);
            $selectedIds = $answer ? $this->selectedOptionIds($answer) : [];

            return [
                'id' => $question->id,
                'question' => $question->question,
                'type' => $question->type,
                'image' => $this->formatImage($question->image_path),
                'order' => $question->order,
                'score' => $answer ? (float) $answer->score : 0,
                'max_score' => $answer ? (float) $answer->max_score : 0,
                'essay_answer' => $question->type === 'essay'
                    ? ($answer->answer_text ?? $answer->answer ?? null)
                    : null,
                'options' => $question->type === 'essay'
                    ? []
                    : $question->options->sortBy('order')->values()->map(fn ($option) => [
                        'id' => $option->id,
                        'option' => $option->option,
                        'image' => $this->formatImage($option->image_path),
                        'is_correct' => (bool) $option->is_correct,
                        'selected' => in_array($option->id, $selectedIds, true),
                    ])->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail pengerjaan.',
            'data' => [
                'attempt_id' => $attempt->id,
                'quiz' => [
                    'id' => $quiz->id,
                    'title' => $quiz->title,
                    'max_score' => $quiz->total_score,
                ],
                'student' => [
                    'id' => $attempt->student_id,
                    'name' => $attempt->student?->user?->name,
                ],
                'submitted_at' => $attempt->submitted_at ?? $attempt->created_at,
                'score' => $attempt->score,
                'questions' => $questions,
            ],
        ]);
    }
}
