<?php

namespace App\Http\Controllers\Api\teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherClass;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeacherClassContentController extends Controller
{
    private function formatRombel($rombel): ?string
    {
        if (!$rombel) {
            return null;
        }

        return trim(preg_replace('/\s+/', ' ',
            $rombel->jenjang . ' ' .
            ($rombel->schoolMajor?->major?->kode_jur ?? '') . ' ' .
            $rombel->name
        ));
    }
    
    public function index(Request $request, int $classId)
    {
        $teacher = $request->user()->teacher;

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun guru.',
            ], 403);
        }

        // Pastikan kelas merupakan milik guru yang sedang login
        $teacherClass = TeacherClass::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->with(['schoolMapel', 'rombel',
                'topics' => function ($query) {
                    $query->where('is_active', true)->orderBy('id');
                },
                'topics.materials' => function ($query) {
                    $query->where('is_published', true)->orderByDesc('created_at');
                },
                'topics.assignments' => function ($query) {
                    $query->where('is_published', true)->orderByDesc('created_at');
                },
                'topics.quizzes' => function ($query) {
                    $query->where('is_published', true)->orderByDesc('created_at');
                },
            ])
            ->first();

        if (!$teacherClass) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas digital tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        $topics = $teacherClass->topics->map(function ($topic) {
            $contents = collect();

            // Materi
            foreach ($topic->materials as $material) {
                $contents->push([
                    'id' => $material->id,
                    'type' => 'material',
                    'title' => $material->title,
                    'description' => $material->description,
                    'is_published' => (bool) $material->is_published,
                    'status' => $material->is_published ? 'published' : 'draft',
                    'created_at' => $material->created_at,
                    'updated_at' => $material->updated_at,
                ]);
            }

            // Assignment
            foreach ($topic->assignments as $assignment) {
                $contents->push([
                    'id' => $assignment->id,
                    'type' => 'assignment',
                    'title' => $assignment->title,
                    'description' => $assignment->description,
                    'is_published' => (bool) $assignment->is_published,
                    'status' => $assignment->is_published ? 'published' : 'draft',
                    'created_at' => $assignment->created_at,
                    'updated_at' => $assignment->updated_at,
                ]);
            }

            // Quizzes
            foreach ($topic->quizzes as $quiz) {
                $contents->push([
                    'id' => $quiz->id,
                    'type' => 'quizzes',
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'is_published' => (bool) $quiz->is_published,
                    'status' => $quiz->is_published ? 'published' : 'draft',
                    'created_at' => $quiz->created_at,
                    'updated_at' => $quiz->updated_at,
                ]);
            }

            // Urutkan berdasarkan waktu dibuat
            $contents = $contents->sortByDesc('created_at')->values();

            return [
                'id' => $topic->id,
                'name' => $topic->name,
                'contents' => $contents,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil isi kelas digital.',
            'data' => [
                'id' => $teacherClass->id,
                'name' => $teacherClass->name,

                'school_mapel' => $teacherClass->schoolMapel
                    ? [
                        'id' => $teacherClass->schoolMapel->id,
                        'name' => $teacherClass->schoolMapel->masterMapel->name,
                    ] : null,
    
                'rombel' => $teacherClass->rombel
                    ? [
                        'id' => $teacherClass->rombel->id,
                        'name' => $this->formatRombel($teacherClass->rombel),
                    ] : null,

                'description' => $teacherClass->description,
                'tahun_ajaran' => $teacherClass->tahun_ajaran,
                'join_code' => $teacherClass->join_code,
                'is_active' => (bool) $teacherClass->is_active,
                'topics' => $topics,
            ],
        ]);
    }

    public function show(Request $request, int $classId)
    {
        $teacher = $request->user()->teacher;

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun guru.',
            ], 403);
        }

        $teacherClass = TeacherClass::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->with([
                'schoolMapel.masterMapel',
                'rombel.schoolMajor.major',
                'teacher.user',
            ])
            ->first();

        if (!$teacherClass) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas digital tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        $teacherUser = $teacherClass->teacher?->user;

        $photo = $teacherClass->teacher?->photo ?? $teacherUser?->photo;

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil ikhtisar kelas.',
            'data' => [
                'id' => $teacherClass->id,
                'name' => $teacherClass->name,
                'school_mapel' => $teacherClass->schoolMapel?->masterMapel?->name,
                'teacher' => [
                    'id' => $teacherClass->teacher?->id,
                    'name' => $teacherUser?->name ?? $teacherClass->teacher?->name,
                    'photo' => $photo ? Storage::url($photo) : null,
                ],
                'description' => $teacherClass->description,
                'rombel' => $teacherClass->rombel
                    ? trim(
                        $teacherClass->rombel->jenjang . ' ' .
                        ($teacherClass->rombel->schoolMajor?->major?->kode_jur ?? '') . ' ' .
                        $teacherClass->rombel->name
                    ) : null,
                'tahun_ajaran' => $teacherClass->tahun_ajaran,
                'join_code' => $teacherClass->join_code,
                'is_active' => (bool) $teacherClass->is_active,
            ],
        ]);
    }

    public function students(Request $request, int $classId)
    {
        $teacher = $request->user()->teacher;

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun guru.',
            ], 403);
        }

        $teacherClass = TeacherClass::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->first();

        if (!$teacherClass) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas digital tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        $students = $teacherClass->students()
            ->with('user')
            ->get()
            ->sortBy(fn ($student) => strtolower($student->user?->name ?? $student->name ?? ''))
            ->values();

        // Ambil semua tugas & kuis terbit sekali saja (hindari N+1)
        $assignments = $teacherClass->assignments()
            ->where('is_published', true)
            ->with(['students', 'submissions'])
            ->get();

        $quizzes = $teacherClass->quizzes()
            ->where('is_published', true)
            ->with(['students', 'attempts'])
            ->get();

        $tasks = $assignments->map(fn ($a) => [
                'all' => $a->assign_to === 'all',
                'assigned' => $a->students->pluck('id')->all(),
                'done' => $a->submissions->pluck('student_id')->unique()->all(),
            ])
            ->concat($quizzes->map(fn ($q) => [
                'all' => $q->assign_to === 'all',
                'assigned' => $q->students->pluck('id')->all(),
                'done' => $q->attempts->pluck('student_id')->unique()->all(),
            ]));

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar siswa.',
            'data' => [
                'class_id' => $teacherClass->id,
                'class_name' => $teacherClass->name,
                'total_students' => $students->count(),
                'students' => $students->map(function ($student) use ($tasks) {
                    $photo = $student->photo ?? $student->user?->photo;

                    $assigned = $tasks->filter(
                        fn ($t) => $t['all'] || in_array($student->id, $t['assigned'])
                    );

                    return [
                        'id' => $student->id,
                        'name' => $student->user?->name ?? $student->name,
                        'photo' => $photo ? Storage::url($photo) : null,
                        'task_progress' => [
                            'completed' => $assigned
                                ->filter(fn ($t) => in_array($student->id, $t['done']))
                                ->count(),
                            'total' => $assigned->count(),
                        ],
                        // Diisi setelah disambungkan dengan tabel presensi.
                        'attendance' => null,
                    ];
                })->values(),
            ],
        ]);
    }

    public function studentDetail(Request $request, int $classId, int $studentId) 
    {
        $teacher = $request->user()->teacher;

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun guru.',
            ], 403);
        }

        $teacherClass = TeacherClass::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->first();

        if (!$teacherClass) {
            return response()->json([
                'success' => false,
                'message' => 'Kelas digital tidak ditemukan atau bukan milik Anda.',
            ], 404);
        }

        $student = $teacherClass->students()
            ->with(['user', 'rombel.schoolMajor.major'])
            ->where('students.id', $studentId)
            ->first();

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Siswa tidak ditemukan di kelas digital ini.',
            ], 404);
        }

        $user = $student->user;
        $photo = $student->photo ?? $user?->photo;

        $completed = collect();
        $notSubmitted = collect();

        // ===== Tugas =====
        $assignments = $teacherClass->assignments()
            ->where('is_published', true)
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhereHas('students', fn ($s) => $s->where('students.id', $student->id));
            })
            ->with(['submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->get();

        foreach ($assignments as $assignment) {
            $submission = $assignment->submissions->first();

            if ($submission) {
                $completed->push([
                    'id' => $assignment->id,
                    'type' => 'assignment',
                    'title' => $assignment->title,
                    'date' => $submission->submitted_at,
                    'score' => $submission->score,
                    'max_score' => $assignment->max_score,
                ]);
            } else {
                $notSubmitted->push([
                    'id' => $assignment->id,
                    'type' => 'assignment',
                    'title' => $assignment->title,
                    'date' => $assignment->deadline,
                    'score' => null,
                    'max_score' => $assignment->max_score,
                ]);
            }
        }

        // ===== Kuis =====
        $quizzes = $teacherClass->quizzes()
            ->where('is_published', true)
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhereHas('students', fn ($s) => $s->where('students.id', $student->id));
            })
            ->with(['attempts' => fn ($q) => $q->where('student_id', $student->id)])
            ->get();

        foreach ($quizzes as $quiz) {
            $attempt = $quiz->attempts->first();

            if ($attempt) {
                $completed->push([
                    'id' => $quiz->id,
                    'type' => 'quizzes',
                    'title' => $quiz->title,
                    'date' => $attempt->submitted_at ?? $attempt->created_at,
                    'score' => $attempt->score,
                    'max_score' => $quiz->total_score,
                ]);
            } else {
                $notSubmitted->push([
                    'id' => $quiz->id,
                    'type' => 'quizzes',
                    'title' => $quiz->title,
                    'date' => $quiz->deadline,
                    'score' => null,
                    'max_score' => $quiz->total_score,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail siswa.',
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $user?->name ?? $student->name,
                    'photo' => $photo ? Storage::url($photo) : null,
                    'phone' => $user?->phone,
                    'nis' => $student->nis,
                    'nisn' => $student->nisn,
                    'rombel' => $this->formatRombel($student->rombel),
                    'tahun_ajaran' => $teacherClass->tahun_ajaran,
                ],
                'completed' => $completed->sortByDesc('date')->values(),
                'not_submitted' => $notSubmitted->sortBy('date')->values(),
            ],
        ]);
    }
}
