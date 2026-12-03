<?php

namespace App\Http\Controllers\Api\student\kelas;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\TeacherClass;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherClassQuiz;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentClassContentController extends Controller
{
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
     * Format nama rombel.
     */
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

    /**
     * Daftar kelas digital yang sudah diikuti siswa.
     */
    public function classes(Request $request)
    {
        $student = $this->getStudent($request);

        $classes = TeacherClass::query()
            ->where('is_active', true)
            ->whereHas('students', fn ($q) => $q->where('students.id', $student->id))
            ->with(['schoolMapel.masterMapel', 'rombel.schoolMajor.major', 'teacher.user'])
            ->latest()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar kelas.',
            'data' => [
                'classes' => $classes->map(function ($class) {
                    $teacherUser = $class->teacher?->user;
                    $photo = $class->teacher?->photo ?? $teacherUser?->photo;

                    return [
                        'id' => $class->id,
                        'name' => $class->name,
                        'school_mapel' => $class->schoolMapel?->masterMapel?->name,
                        'rombel' => $this->formatRombel($class->rombel),
                        'tahun_ajaran' => $class->tahun_ajaran,
                        'teacher' => [
                            'id' => $class->teacher?->id,
                            'name' => $teacherUser?->name ?? $class->teacher?->name,
                            'photo' => $photo ? Storage::url($photo) : null,
                        ],
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Ambil kelas yang sudah diikuti siswa.
     */
    private function getStudentClass(Student $student, int $classId): TeacherClass 
    {
        $teacherClass = TeacherClass::query()
            ->where('id', $classId)
            ->where('is_active', true)
            ->whereHas('students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->with([
                'schoolMapel.masterMapel',
                'rombel.schoolMajor.major',
                'teacher.user',
                'topics' => function ($query) {
                    $query->where('is_active', true)->orderBy('id');
                },
                'topics.materials' => function ($query) {
                    $query->where('is_published', true)->orderByDesc('created_at');
                },
                'topics.assignments' => function ($query) use ($student) {
                    $query->where('is_published', true)
                        ->where(function ($q) use ($student) {
                            $q->where('assign_to', 'all')
                                ->orWhere(function ($selected) use ($student) {
                                    $selected->where(
                                        'assign_to',
                                        'selected'
                                    )->whereHas(
                                        'students',
                                        function ($students) use ($student) {
                                            $students->where(
                                                'students.id',
                                                $student->id
                                            );
                                        }
                                    );
                                });
                        })
                        ->orderByDesc('created_at');
                },
                'topics.quizzes' => function ($query) use ($student) {
                    $query->where('is_published', true)
                        ->where(function ($q) use ($student) {
                            $q->where('assign_to', 'all')
                                ->orWhere(function ($selected) use ($student) {
                                    $selected->where(
                                        'assign_to',
                                        'selected'
                                    )->whereHas(
                                        'students',
                                        function ($students) use ($student) {
                                            $students->where(
                                                'students.id',
                                                $student->id
                                            );
                                        }
                                    );
                                });
                        })
                        ->orderByDesc('created_at');
                },
            ])
            ->first();

        if (!$teacherClass) {
            abort(response()->json([
                'success' => false,
                'message' => 'Kelas tidak ditemukan, tidak aktif, atau kamu belum bergabung dengan kelas ini.',
            ], 404));
        }

        return $teacherClass;
    }

    /**
     * Menampilkan materi, tugas, dan kuis dari satu kelas.
     */
    public function index(Request $request, int $classId)
    {
        $student = $this->getStudent($request);

        $teacherClass = $this->getStudentClass(
            $student,
            $classId
        );

        $teacherUser = $teacherClass->teacher?->user;
        $teacherPhoto = $teacherClass->teacher?->photo ?? $teacherUser?->photo;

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
                    'status' => 'published',
                    'created_at' => $material->created_at,
                    'updated_at' => $material->updated_at,
                ]);
            }

            // Tugas
            foreach ($topic->assignments as $assignment) {
                $contents->push([
                    'id' => $assignment->id,
                    'type' => 'assignment',
                    'title' => $assignment->title,
                    'description' => $assignment->description,
                    'deadline' => $assignment->deadline ?? null,
                    'max_score' => $assignment->max_score ?? null,
                    'is_published' => (bool) $assignment->is_published,
                    'status' => 'published',
                    'created_at' => $assignment->created_at,
                    'updated_at' => $assignment->updated_at,
                ]);
            }

            // Kuis
            foreach ($topic->quizzes as $quiz) {
                $contents->push([
                    'id' => $quiz->id,
                    'type' => 'quiz',
                    'title' => $quiz->title,
                    'description' => $quiz->description,
                    'deadline' => $quiz->deadline ?? null,
                    'is_published' => (bool) $quiz->is_published,
                    'status' => 'published',
                    'created_at' => $quiz->created_at,
                    'updated_at' => $quiz->updated_at,
                ]);
            }

            // Gabungkan dan urutkan konten berdasarkan tanggal terbaru.
            $contents = $contents->sortByDesc('created_at')->values();

            return [
                'id' => $topic->id,
                'name' => $topic->name,
                'contents' => $contents,
            ];
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil isi kelas digital.',
            'data' => [
                'id' => $teacherClass->id,
                'name' => $teacherClass->name,

                'school_mapel' => $teacherClass->schoolMapel
                    ? [
                        'id' => $teacherClass->schoolMapel->id,
                        'name' => $teacherClass->schoolMapel
                            ->masterMapel?->name,
                    ]
                    : null,

                'rombel' => $teacherClass->rombel
                    ? [
                        'id' => $teacherClass->rombel->id,
                        'name' => trim(
                            $teacherClass->rombel->jenjang . ' ' .
                            ($teacherClass->rombel->schoolMajor
                                ?->major?->kode_jur ?? '') . ' ' .
                            $teacherClass->rombel->name
                        ),
                    ]
                    : null,

                'description' => $teacherClass->description,
                'tahun_ajaran' => $teacherClass->tahun_ajaran,
                'teacher' => [
                    'id' => $teacherClass->teacher?->id,
                    'name' => $teacherUser?->name ?? $teacherClass->teacher?->name,
                    'photo' => $teacherPhoto ? Storage::url($teacherPhoto) : null,
                ],
                'topics' => $topics,
            ],
        ]);
    }

    public function tasks(Request $request)
    {
        $student = $this->getStudent($request);

        $classes = TeacherClass::query()
            ->where('is_active', true)
            ->whereHas('students', fn ($q) => $q->where('students.id', $student->id))
            ->with(['schoolMapel.masterMapel', 'teacher.user'])
            ->get()
            ->keyBy('id');

        $assignedToStudent = function ($query) use ($student) {
            $query->where('assign_to', 'all')
                ->orWhere(function ($selected) use ($student) {
                    $selected->where('assign_to', 'selected')
                        ->whereHas('students', fn ($s) => $s->where('students.id', $student->id));
                });
        };

        $iso = fn ($v) => $v ? Carbon::parse($v)->toIso8601String() : null;

        $statusOf = function (bool $done, $deadline) {
            if ($done) {
                return 'completed';
            }
            if ($deadline && Carbon::parse($deadline)->isPast()) {
                return 'overdue';
            }
            return 'assigned';
        };

        $meta = function ($classId) use ($classes) {
            $class = $classes->get($classId);
            $teacher = $class?->teacher;
            $photo = $teacher?->photo ?? $teacher?->user?->photo;

            return [
                'class_name' => $class?->name,
                'subject_name' => $class?->schoolMapel?->masterMapel?->name ?? $class?->name,
                'teacher_name' => $teacher?->user?->name ?? $teacher?->name,
                'teacher_avatar' => $photo ? Storage::url($photo) : null,
            ];
        };

        $assignments = TeacherClassAssignment::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', true)
            ->where($assignedToStudent)
            ->with(['submissions' => fn ($q) => $q->where('student_id', $student->id)])
            ->get()
            ->map(fn ($a) => array_merge([
                'id' => $a->id,
                'type' => 'assignment',
                'teacher_class_id' => $a->teacher_class_id,
                'title' => $a->title,
                'description' => $a->description,
                'created_at' => $iso($a->created_at),
                'deadline' => $iso($a->deadline),
                'status' => $statusOf($a->submissions->isNotEmpty(), $a->deadline),
            ], $meta($a->teacher_class_id)));

        $quizzes = TeacherClassQuiz::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', true)
            ->where($assignedToStudent)
            ->with(['attempts' => fn ($q) => $q->where('student_id', $student->id)])
            ->get()
            ->map(fn ($qz) => array_merge([
                'id' => $qz->id,
                'type' => 'quiz',
                'teacher_class_id' => $qz->teacher_class_id,
                'title' => $qz->title,
                'description' => $qz->description,
                'created_at' => $iso($qz->created_at),
                'deadline' => $iso($qz->deadline),
                'status' => $statusOf(
                    $qz->attempts->whereNotNull('submitted_at')->isNotEmpty(),
                    $qz->deadline
                ),
            ], $meta($qz->teacher_class_id)));

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar tugas.',
            'data' => [
                'tasks' => $assignments->concat($quizzes)->sortByDesc('created_at')->values(),
            ],
        ]);
    }
}
