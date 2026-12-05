<?php

namespace App\Http\Controllers\Api\student\kelas;

use App\Http\Controllers\Controller;
use App\Models\Guardian;
use App\Models\Student;
use App\Models\TeacherClass;
use App\Models\TeacherClassAssignment;
use App\Notifications\MonisaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class StudentClassAssignmentController extends Controller
{
    /**
     * Ambil siswa yang login.
     */
    private function getStudent(Request $request): Student
    {
        $student = $request->user()?->student;

        if (!$student) {
            abort(response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun siswa.',
            ], 403));
        }

        return $student;
    }

    /**
     * Pastikan siswa tergabung dalam kelas.
     */
    private function getStudentClass(Student $student, int $classId): TeacherClass 
    {
        $teacherClass = TeacherClass::query()
            ->whereKey($classId)
            ->where('is_active', true)
            ->whereHas('students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->first();

        if (!$teacherClass) {
            abort(response()->json([
                'success' => false,
                'message' => 'Kelas tidak ditemukan atau kamu belum bergabung.',
            ], 404));
        }

        return $teacherClass;
    }

    /**
     * Kirim notifikasi submit tugas kepada guru.
     */
    private function notifyStudentAssignment(TeacherClassAssignment $assignment, Student $student): void
    {
        $student->loadMissing('user');
        $studentName = $student->user->name;

        // Ambil wali siswa
        $guardians = Guardian::with('user')
            ->where('student_id', $student->id)
            ->get();

        // Ambil guru kelas
        $teacherClass = $assignment->teacherClass;
        $teacherClass->loadMissing('teacher.user');
        $teacherUser = $teacherClass->teacher?->user;

        // Data context
        $context = [
            'assignment_id' => $assignment->id,
            'teacher_class_id' => $teacherClass->id,
            'student_id' => $student->id,
            'student_name' => $studentName,
            'assignment_title' => $assignment->title,
            'start_at' => $assignment->start_at,
            'deadline' => $assignment->deadline,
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
                $guardian->user?->notify(new MonisaNotification([
                    'type' => 'child_assignment',
                    'title' => 'Tugas Selesai',
                    'message' => "{$studentName} telah menyelesaikan tugas {$assignment->title}.",
                    'actor' => $actor,
                    'context' => $context,
                    'action' => [
                        'screen' => 'child_assignment',
                        'student_id' => $student->id,
                        'assignment_id' => $assignment->id,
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
                    'type' => 'student_assignment',
                    'title' => 'Tugas Baru untuk Siswa',
                    'message' => "{$studentName} memiliki tugas baru: {$assignment->title}.",
                    'actor' => $actor,
                    'context' => $context,
                    'action' => [
                        'screen' => 'assignment_submissions',
                        'teacher_class_id' => $teacherClass->id,
                        'assignment_id' => $assignment->id,
                    ],
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }

    /**
     * Pastikan tugas dipublikasikan dan ditujukan kepada siswa.
     */
    private function getAssignment(TeacherClass $teacherClass, Student $student, int $assignmentId): TeacherClassAssignment 
    {
        $assignment = $teacherClass->assignments()
            ->whereKey($assignmentId)
            ->where('is_published', true)
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhere(function ($selected) use ($student) {
                        $selected->where('assign_to', 'selected')
                            ->whereHas('students', function ($students) use ($student) {
                                $students->where('students.id', $student->id);
                            });
                    });
            })
            ->with(['topic', 'files'])
            ->first();

        if (!$assignment) {
            abort(response()->json([
                'success' => false,
                'message' => 'Tugas tidak ditemukan atau tidak ditujukan kepadamu.',
            ], 404));
        }

        return $assignment;
    }

    /**
     * Format file.
     */
    private function formatFiles($files): array
    {
        return $files->map(function ($file) {
            return [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'url' => Storage::url($file->file_path),
                'mime_type' => $file->mime_type,
                'file_size' => $file->file_size,
            ];
        })->values()->all();
    }

    /**
     * Format tugas untuk siswa.
     */
    private function formatAssignment(TeacherClassAssignment $assignment, $submission = null): array 
    {
        return [
            'id' => $assignment->id,
            'teacher_class_id' => $assignment->teacher_class_id,
            'topic' => $assignment->topic ? [
                'id' => $assignment->topic->id,
                'name' => $assignment->topic->name,
            ] : null,
            'title' => $assignment->title,
            'description' => $assignment->description,
            'created_at' => $assignment->created_at,
            'type' => 'file_submission',
            'start_at' => $assignment->start_at,
            'deadline' => $assignment->deadline,
            'max_score' => $assignment->max_score,
            'files' => $this->formatFiles($assignment->files),
            'submission' => $submission ? [
                'id' => $submission->id,
                'submitted_at' => $submission->submitted_at,
                'status' => $submission->status,
                'score' => $submission->score,
                'feedback' => $submission->feedback,
                'graded_at' => $submission->graded_at,
                'files' => $this->formatFiles($submission->files),
            ] : null,
        ];
    }

    /**
     * Daftar tugas yang ditujukan kepada siswa.
     */
    public function index(Request $request, int $classId)
    {
        $student = $this->getStudent($request);
        $teacherClass = $this->getStudentClass($student, $classId);

        $assignments = $teacherClass->assignments()
            ->where('is_published', true)
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhere(function ($selected) use ($student) {
                        $selected->where('assign_to', 'selected')
                            ->whereHas('students', function ($students) use ($student) {
                                $students->where('students.id', $student->id);
                            });
                    });
            })
            ->with([
                'topic',
                'files',
                'submissions' => function ($query) use ($student) {
                    $query->where('student_id', $student->id)
                        ->with('files');
                },
            ])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar tugas.',
            'data' => [
                'teacher_class' => [
                    'id' => $teacherClass->id,
                    'name' => $teacherClass->name,
                ],
                'assignments' => $assignments->map(function ($assignment) {
                    $submission = $assignment->submissions->first();

                    return $this->formatAssignment(
                        $assignment,
                        $submission
                    );
                })->values(),
            ],
        ]);
    }

    /**
     * Detail tugas dan status pengumpulan milik siswa.
     */
    public function show(Request $request, int $classId, int $assignmentId) 
    {
        $student = $this->getStudent($request);
        $teacherClass = $this->getStudentClass($student, $classId);

        $teacherClass->load('teacher.user');

        $assignment = $this->getAssignment(
            $teacherClass,
            $student,
            $assignmentId
        );

        $submission = $assignment->submissions()
            ->where('student_id', $student->id)
            ->with('files')
            ->first();

        $teacher = $teacherClass->teacher;
        $teacherUser = $teacher?->user;
        $photo = $teacher?->photo ?? $teacherUser?->photo;

        $data = $this->formatAssignment($assignment, $submission);

        $data['teacher'] = [
            'id' => $teacher?->id,
            'name' => $teacherUser?->name ?? $teacher?->name,
            'photo' => $photo ? Storage::url($photo) : null,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail tugas.',
            'data' => $data,
        ]);
    }

    /**
     * Mengirim jawaban berupa satu atau beberapa file.
     */
    public function submit(Request $request, int $classId, int $assignmentId) 
    {
        $student = $this->getStudent($request);
        $teacherClass = $this->getStudentClass($student, $classId);

        $assignment = $this->getAssignment(
            $teacherClass,
            $student,
            $assignmentId
        );

        $validated = $request->validate([
            'files' => 'required|array|min:1|max:3',
            'files.*' => [
                'required',
                'file',
                'max:20480',
                'mimes:pdf,ppt,pptx,doc,docx,xls,xlsx,txt,jpg,jpeg,png',
            ],
        ]);

        if ($assignment->start_at && now()->lt($assignment->start_at)) {
            return response()->json([
                'success' => false,
                'message' => 'Tugas belum dapat dikumpulkan.',
            ], 422);
        }

        if ($assignment->deadline && now()->gt($assignment->deadline)) {
            return response()->json([
                'success' => false,
                'message' => 'Batas waktu pengumpulan tugas telah berakhir.',
            ], 422);
        }

        // Tidak mengizinkan pengumpulan ulang.
        if ($assignment->submissions()
            ->where('student_id', $student->id)
            ->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu sudah mengumpulkan tugas ini. Pengumpulan ulang tidak diperbolehkan.',
            ], 422);
        }

        $storedPaths = [];

        try {
            $submission = DB::transaction(function () use (
                $request,
                $assignment,
                $student,
                &$storedPaths
            ) {
                $submission = $assignment->submissions()->create([
                    'student_id' => $student->id,
                    'submitted_at' => now(),
                    'status' => 'submitted',
                    'score' => null,
                    'feedback' => null,
                ]);

                foreach ($request->file('files') as $file) {
                    $path = $file->store(
                        'teacher-class-assignment-submissions/' . $submission->id,
                        'public'
                    );

                    $storedPaths[] = $path;

                    $submission->files()->create([
                        'original_name' => $file->getClientOriginalName(),
                        'file_path' => $path,
                        'mime_type' => $file->getMimeType(),
                        'file_size' => $file->getSize(),
                    ]);
                }

                return $submission;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($storedPaths);

            throw $e;
        }

        $submission->load('files');

        try {
            $this->notifyStudentAssignment($assignment, $student);
        } catch (\Throwable $e) {
            report($e);
        }

        return response()->json([
            'success' => true,
            'message' => 'Jawaban tugas berhasil dikumpulkan.',
            'data' => [
                'id' => $submission->id,
                'assignment_id' => $assignment->id,
                'submitted_at' => $submission->submitted_at,
                'status' => $submission->status,
                'score' => $submission->score,
                'feedback' => $submission->feedback,
                'files' => $this->formatFiles($submission->files),
            ],
        ], 201);
    }

    /**
     * Siswa melihat status, nilai, dan feedback tugasnya sendiri.
     */
    public function result(Request $request, int $classId, int $assignmentId) 
    {
        $student = $this->getStudent($request);
        $teacherClass = $this->getStudentClass($student, $classId);

        $assignment = $this->getAssignment(
            $teacherClass,
            $student,
            $assignmentId
        );

        $submission = $assignment->submissions()
            ->where('student_id', $student->id)
            ->with('files')
            ->first();

        if (!$submission) {
            return response()->json([
                'success' => false,
                'message' => 'Kamu belum mengumpulkan tugas ini.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => $submission->status === 'graded'
                ? 'Nilai tugas berhasil diambil.'
                : 'Tugas belum dinilai oleh guru.',
            'data' => [
                'assignment' => [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'max_score' => $assignment->max_score,
                    'deadline' => $assignment->deadline,
                ],
                'submission' => [
                    'id' => $submission->id,
                    'submitted_at' => $submission->submitted_at,
                    'status' => $submission->status,
                    'score' => $submission->score,
                    'feedback' => $submission->feedback,
                    'graded_at' => $submission->graded_at,
                    'files' => $this->formatFiles($submission->files),
                ],
            ],
        ]);
    }
}
