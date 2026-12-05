<?php

namespace App\Http\Controllers\Api\parent;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\TeacherClass;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherClassQuiz;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ParentHomeController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $guardian = $user->guardian;

        if (!$guardian || !$guardian->student_id) {
            return response()->json([
                'success' => false,
                'message' => 'Data orang tua tidak ditemukan.',
            ], 404);
        }

        $studentId = $guardian->student_id;

        $year = $request->integer('year', now()->year);
        $month = $request->integer('month', now()->month);

        // ===== Kalender presensi =====
        $kalender = Attendance::where('student_id', $studentId)
            ->whereYear('tanggal', $year)
            ->whereMonth('tanggal', $month)
            ->orderBy('tanggal')
            ->orderBy('jam')
            ->get()
            ->map(fn ($a) => [
                'tanggal' => $a->tanggal,
                'status' => $a->status,
            ])
            ->values();

        // ===== Presensi terbaru =====
        $latest = Attendance::with('rombel')
            ->where('student_id', $studentId)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam')
            ->first();

        $presensiTerbaru = $latest ? [
            'tanggal' => $latest->tanggal,
            'status' => $latest->status,
            'jam' => $latest->jam,
            'keterangan' => $latest->keterangan,
            'lampiran' => $latest->lampiran ? Storage::url($latest->lampiran) : null,
            'rombel' => $latest->rombel ? [
                'id' => $latest->rombel->id,
                'nama' => $latest->rombel->name,
            ] : null,
        ] : null;

        // ===== Tugas & kuis terbaru =====
        $iso = fn ($v) => $v ? Carbon::parse($v)->toIso8601String() : null;

        $classes = TeacherClass::query()
            ->with('teacher.user')
            ->where('is_active', true)
            ->whereHas('students', fn ($q) => $q->where('students.id', $studentId))
            ->get()
            ->keyBy('id');

        $teacherOf = function ($classId) use ($classes) {
            $class = $classes->get($classId);
            $teacher = $class?->teacher;
            $photo = $teacher?->photo ?? $teacher?->user?->photo;

            return [
                'subject_name' => $class ? trim(Str::before($class->name, ' - ')) : null,
                'teacher_name' => $teacher?->user?->name ?? $teacher?->name,
                'teacher_avatar' => $photo ? Storage::url($photo) : null,
            ];
        };

        $assignedToStudent = function ($query) use ($studentId) {
            $query->where('assign_to', 'all')
                ->orWhere(function ($selected) use ($studentId) {
                    $selected->where('assign_to', 'selected')
                        ->whereHas('students', fn ($s) => $s->where('students.id', $studentId));
                });
        };

        $notExpired = fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', now());

        $assignments = TeacherClassAssignment::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', true)
            ->where($assignedToStudent)
            ->where($notExpired)
            ->where(fn ($q) => $q->whereNull('start_at')->orWhere('start_at', '<=', now()))
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $studentId))
            ->latest()
            ->limit(3)
            ->get();

        $quizzes = TeacherClassQuiz::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', true)
            ->where($assignedToStudent)
            ->where($notExpired)
            ->whereDoesntHave('attempts', fn ($q) => $q
                ->where('student_id', $studentId)
                ->whereNotNull('submitted_at'))
            ->with(['attempts' => fn ($q) => $q->where('student_id', $studentId)])
            ->latest()
            ->limit(3)
            ->get();

        $tugas = $assignments->map(fn ($a) => array_merge([
                'id' => $a->id,
                'type' => 'assignment',
                'teacher_class_id' => $a->teacher_class_id,
                'class_name' => $classes->get($a->teacher_class_id)?->name,
                'title' => $a->title,
                'description' => $a->description,
                'created_at' => $iso($a->created_at),
                'deadline' => $iso($a->deadline),
                'status' => 'Ditugaskan',
            ], $teacherOf($a->teacher_class_id)))
            ->concat($quizzes->map(fn ($q) => array_merge([
                'id' => $q->id,
                'type' => 'quiz',
                'teacher_class_id' => $q->teacher_class_id,
                'class_name' => $classes->get($q->teacher_class_id)?->name,
                'title' => $q->title,
                'description' => $q->description,
                'created_at' => $iso($q->created_at),
                'deadline' => $iso($q->deadline),
                'status' => $q->attempts->isNotEmpty() ? 'in_progress' : 'Ditugaskan',
            ], $teacherOf($q->teacher_class_id))))
            ->sortByDesc('created_at')
            ->take(3)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Data beranda orang tua berhasil diambil.',
            'data' => [
                'orang_tua' => [
                    'id' => $user->id,
                    'nama' => $user->name,
                ],
                'siswa' => [
                    'id' => $studentId,
                ],
                'periode' => [
                    'tahun' => $year,
                    'bulan' => $month,
                ],
                'kalender_kehadiran' => $kalender,
                'presensi_terbaru' => $presensiTerbaru,
                'tugas' => $tugas,
            ],
        ]);
    }
}
