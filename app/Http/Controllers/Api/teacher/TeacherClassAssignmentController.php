<?php

namespace App\Http\Controllers\Api\teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherClass;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherClassTopic;
use App\Notifications\MonisaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeacherClassAssignmentController extends Controller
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
     * Mengirim notifikasi tugas baru kepada siswa penerima. Hanya dipanggil ketika tugas sudah published.
     */
    private function notifyStudentsAboutAssignment(TeacherClass $teacherClass, TeacherClassAssignment $assignment): void 
    {
        $teacher = $teacherClass->teacher;
        $teacherUser = $teacher?->user;

        $teacherName = $teacherUser?->name ?? 'Guru';

        $teacherPhoto = $teacherUser?->photo
            ? Storage::url($teacherUser->photo)
            : null;

        // Mengambil siswa berdasarkan pivot assignment.
        // Berlaku untuk assign_to all maupun selected.
        $students = $assignment->students()->with('user')->get();

        foreach ($students as $student) {
            $studentUser = $student->user;

            if (!$studentUser) {
                continue;
            }

            $studentUser->notify(new MonisaNotification([
                'type' => 'assignment_published',
                'title' => 'Tugas Baru Tersedia!',
                'message' => $teacherName .
                    ' telah memberikan tugas ' .
                    $assignment->title .
                    ' pada kelas ' .
                    $teacherClass->name . '.',

                'actor' => [
                    'name' => $teacherName,
                    'photo' => $teacherPhoto,
                ],

                'context' => [
                    'teacher_class_id' => $teacherClass->id,
                    'class_name' => $teacherClass->name,
                    'activity_name' => $assignment->title,
                    'deadline' => $assignment->deadline,
                ],

                'action' => [
                    'screen' => 'assignment_detail',
                    'teacher_class_id' => $teacherClass->id,
                    'assignment_id' => $assignment->id,
                ],
            ]));
        }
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
                'message' => 'Bab tidak ditemukan.',
            ], 404));
        }

        return $topic;
    }

    /**
     * Format file.
     */
    private function formatFiles($files)
    {
        return $files->map(function ($file) {
            return [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'url' => Storage::url($file->file_path),
                'mime_type' => $file->mime_type,
                'file_size' => $file->file_size,
            ];
        })->values();
    }

    /**
     * Format gambar.
     */
    private function formatImage(?string $path)
    {
        return $path ? Storage::url($path) : null;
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
     * Format tugas.
     */
    private function formatAssignment($assignment, $classStudents = null)
    {
        $students = ($assignment->assign_to === 'all' && $classStudents !== null)
            ? $classStudents : ($assignment->students ?? collect());

        $teacher = request()->user()?->teacher;
        return [
            'id' => $assignment->id,
            'teacher_class_id' => $assignment->teacher_class_id,
            'teacher' => $teacher ? [
                'id' => $teacher->id,
                'name' => $teacher->user?->name ?? request()->user()->name,
                'photo' => $this->formatImage($teacher->user?->photo), // isi dengan URL foto profil kalau ada
            ] : null,
            'topic' => $assignment->topic
                ? [
                    'id' => $assignment->topic->id,
                    'name' => $assignment->topic->name,
                ] : null,
            'title' => $assignment->title,
            'description' => $assignment->description,
            'type' => 'file_submission',
            'start_at' => $assignment->start_at,
            'deadline' => $assignment->deadline,
            'max_score' => $assignment->max_score,
            'is_published' => $assignment->is_published,
            'created_at' => $assignment->created_at,
            'updated_at' => $assignment->updated_at,
            'files' => $this->formatFiles($assignment->files),
            'assign_to' => $assignment->assign_to ?? null,
            'students' => $this->formatStudents($students),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, int $classId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $assignments = $teacherClass->assignments()->with('topic','files','students.user')->withCount('submissions')->latest()->get();

        $classStudents = $this->getClassStudents($teacherClass);

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar tugas.',
            'data' => [
                'teacher_class' => [
                    'id' => $teacherClass->id,
                    'name' => $teacherClass->name,
                ],
                'assignments' => $assignments->map(function ($assignment) use ($classStudents) {
                    $data = $this->formatAssignment($assignment, $classStudents);

                    $data['submission_count'] = $assignment->submissions_count;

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
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $validated = $request->validate([
            'topic_id' => 'required|integer|exists:teacher_class_topics,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'start_at' => 'nullable|date',
            'deadline' => 'nullable|date|after_or_equal:start_at',
            'max_score' => 'required|integer|min:1|max:1000',
            'is_published' => 'nullable|boolean',
            'assign_to' => 'required|in:all,selected',
            'student_ids' => 'required_if:assign_to,selected|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
            'files' => 'nullable|array|max:3',
            'files.*' => 'file|max:20480|mimes:pdf',
        ]);

        $topic = $this->getTopic(
            $teacherClass,
            $validated['topic_id']
        );

        $classStudents = $this->getClassStudents($teacherClass);

        $storedPaths = [];

        try {
            $assignment = $teacherClass->assignments()->create([
                'teacher_class_id' => $teacherClass->id,
                'topic_id' => $topic->id,
                'title' => $validated['title'],
                'description' => $validated['description'] ?? null,
                'start_at' => $validated['start_at'] ?? null,
                'deadline' => $validated['deadline'] ?? null,
                'max_score' => $validated['max_score'],
                'assign_to' => $validated['assign_to'],
                'is_published' => $validated['is_published'] ?? true,
            ]);

            if ($validated['assign_to'] === 'all') {
                //Ambil seluruh siswa yang tergabung dalam Class Digital.
                $studentIds = $teacherClass->students()->pluck('students.id')->toArray();

            } else {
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

            $assignment->students()->sync($studentIds);

            if ($request->hasFile('files')) {
                foreach ($request->file('files') as $file) {
                    $path = $file->store(
                        'teacher-class-assignments/' . $assignment->id,
                        'public'
                    );

                    $storedPaths[] = $path;

                    $assignment->files()->create([
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }

        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPaths);

            throw $e;
        }

        // Jika langsung dipublikasikan, kirim notifikasi.
        if ($assignment->is_published) {
            $this->notifyStudentsAboutAssignment(
                $teacherClass,
                $assignment
            );
        }

        $assignment->load('files', 'topic', 'students.user');

        return response()->json([
            'success' => true,
            'message' => $assignment->is_published
                ? 'Tugas berhasil dipublikasikan.'
                : 'Tugas berhasil disimpan sebagai draft.',
            'data' => $this->formatAssignment($assignment, $classStudents),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $classId, int $assignment)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $assignment = $teacherClass->assignments()->with('topic','files','students.user')->find($assignment);

        if (!$assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail tugas.',
            'data' => $this->formatAssignment($assignment, $this->getClassStudents($teacherClass)),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $classId, int $assignmentId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $assignment = $teacherClass->assignments()->find($assignmentId);

        if (!$assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan.',
            ], 404);
        }

        if ($assignment->submissions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak dapat diubah karena sudah memiliki pengumpulan siswa.',
            ], 422);
        }

        $validated = $request->validate([
            'topic_id' => 'sometimes|required|integer|exists:teacher_class_topics,id',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'start_at' => 'sometimes|nullable|date',
            'deadline' => 'sometimes|nullable|date|after_or_equal:start_at',
            'max_score' => 'sometimes|required|integer|min:1|max:1000',
            'is_published' => 'sometimes|boolean',
            'assign_to' => 'sometimes|required|in:all,selected',
            'student_ids' => 'required_if:assign_to,selected|array|min:1',
            'student_ids.*' => 'integer|exists:students,id',
            'files' => 'nullable|array|max:3',
            'files.*' => 'file|max:20480|mimes:pdf',
        ]);

        // Simpan status sebelum update.
        $wasPublished = (bool) $assignment->is_published;

        $storedPaths = [];

        $topic = TeacherClassTopic::where('id', $validated['topic_id'] ?? $assignment->topic_id)
            ->where('teacher_class_id', $teacherClass->id)
            ->first();

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Topik tidak ditemukan atau bukan bagian dari kelas ini.',
            ], 404);
        }

        if ($request->hasFile('files')) {
            $currentFileCount = $assignment->files()->count();
            $newFileCount = count($request->file('files'));

            if (($currentFileCount + $newFileCount) > 3) {
                return response()->json([
                    'success' => false,
                    'message' => 'Maksimal 3 file untuk setiap tugas.',
                ], 422);
            }
        }

        try {
            $assignment->update([
                'topic_id' => $validated['topic_id'] ?? $assignment->topic_id,
                'title' => $validated['title'] ?? $assignment->title,
                'description' => array_key_exists('description', $validated) ? $validated['description'] : $assignment->description,
                'start_at' => $validated['start_at'] ?? $assignment->start_at,
                'deadline' => array_key_exists('deadline', $validated) ? $validated['deadline'] : $assignment->deadline,
                'max_score' => $validated['max_score'] ?? $assignment->max_score,
                'assign_to' => $validated['assign_to'] ?? $assignment->assign_to,
                'is_published' => $validated['is_published'] ?? $assignment->is_published,
            ]);

            if (isset($validated['assign_to'])) {
                $studentIds = $validated['assign_to'] === 'all'
                    ? $teacherClass->students()->pluck('students.id')->toArray()
                    : $validated['student_ids'];

                $assignment->students()->sync($studentIds);
            }

            if ($request->hasFile('files')) {
                $currentFileCount = $assignment->files()->count();
                $newFileCount = count($request->file('files'));

                if (($currentFileCount + $newFileCount) > 3) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Maksimal 3 file untuk setiap tugas.',
                    ], 422);
                }

                foreach ($request->file('files') as $file) {
                    $path = $file->store(
                        'teacher-class-assignments/' . $assignment->id,
                        'public'
                    );

                    $storedPaths[] = $path;

                    $assignment->files()->create([
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPaths);

            throw $e;
        }

        // Kirim notifikasi hanya jika status berubah draft -> published.
        if (!$wasPublished && $assignment->is_published) {
            $this->notifyStudentsAboutAssignment(
                $teacherClass,
                $assignment
            );
        }

        $assignment->load('files', 'topic', 'students.user');

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil diperbarui.',
            'data' => $this->formatAssignment($assignment, $this->getClassStudents($teacherClass)),
        ]);
    }

    /**
     * Hapus satu file materi.
     */
    public function destroyFile(Request $request, int $classId, int $assignmentId, int $fileId) 
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $assignment = $teacherClass->assignments()->find($assignmentId);

        if (!$assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan.',
            ], 404);
        }

        $file = $assignment->files()->where('id', $fileId)->first();

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File tugas tidak ditemukan.',
            ], 404);
        }

        if ($assignment->submissions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'File tidak dapat dihapus karena tugas sudah memiliki pengumpulan siswa.',
            ], 422);
        }

        // Hapus file fisik.
        Storage::disk('public')->delete($file->file_path);

        // Hapus record file.
        $file->delete();

        return response()->json([
            'success' => true,
            'message' => 'File tugas berhasil dihapus.',
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $classId, int $assignmentId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $assignment = $teacherClass->assignments()->with('files')->find($assignmentId);

        if (!$assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan.',
            ], 404);
        }

        if ($assignment->submissions()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak dapat dihapus karena sudah memiliki pengumpulan siswa.',
            ], 422);
        }

        foreach ($assignment->files as $file) {
            Storage::disk('public')->delete($file->file_path);
        }

        $assignment->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dihapus.',
        ]);
    }

    /**
     * Publish materi
     */
    public function publish(Request $request, int $classId, int $assignmentId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId,
        );

        $assignment = $teacherClass->assignments()
            ->find($assignmentId);

        if (!$assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan.',
            ], 404);
        }

        // Cek status sebelumnya agar tidak mengirim notifikasi berulang.
        $wasPublished = (bool) $assignment->is_published;

        $assignment->update([
            'is_published' => true,
        ]);

        if (!$wasPublished) {
            $this->notifyStudentsAboutAssignment(
                $teacherClass,
                $assignment
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Tugas berhasil dipublikasikan.',
            'data' => $this->formatAssignment(
                $assignment->load('files','topic','students.user'),
                $this->getClassStudents($teacherClass),
            ),
        ]);
    }

    /**
     * Melihat seluruh pengumpulan siswa pada tugas.
     */
    public function submissions(Request $request, int $classId, int $assignmentId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $assignment = $teacherClass->assignments()->find($assignmentId);

        if (!$assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan.',
            ], 404);
        }

        $submissions = $assignment->submissions()->with(['student.user', 'files'])->latest('submitted_at')->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil pengumpulan siswa.',
            'data' => [
                'assignment' => [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'max_score' => $assignment->max_score,
                ],
                'submissions' => $submissions->map(function ($submission) {
                    return [
                        'id' => $submission->id,
                        'student_id' => $submission->student_id,
                        'student_name' => $submission->student->user->name ?? null,
                        'submitted_at' => $submission->submitted_at,
                        'status' => $submission->status,
                        'score' => $submission->score,
                        'feedback' => $submission->feedback,
                        'files' => $this->formatFiles($submission->files),
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Nilai dan feedback
     */
    public function grade(Request $request, int $classId, int $assignmentId, int $submissionId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $assignment = $teacherClass->assignments()->find($assignmentId);

        if (!$assignment) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan.',
            ], 404);
        }

        $submission = $assignment->submissions()->find($submissionId);

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Pengumpulan siswa tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'score' => 'required|integer|min:0|max:' . $assignment->max_score,
            'feedback' => 'nullable|string|max:5000',
        ]);

        $submission->update([
            'score' => $validated['score'],
            'feedback' => array_key_exists('feedback', $validated)
                ? $validated['feedback']
                : $submission->feedback,
            'status' => 'graded',
            'graded_at' => now(),
            'graded_by' => $request->user()->teacher->id,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Nilai tugas berhasil disimpan.',
            'data' => [
                'submission_id' => $submission->id,
                'student_id' => $submission->student_id,
                'score' => $submission->score,
                'max_score' => $assignment->max_score,
                'feedback' => $submission->feedback,
                'status' => $submission->status,
                'graded_at' => $submission->graded_at,
            ],
        ]);
    }
}
