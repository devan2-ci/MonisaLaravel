<?php

namespace App\Http\Controllers\Api\student;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Rombel;
use App\Models\TeacherClass;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherClassQuiz;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StudentHomeController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $student = $user->student;

        if (!$student) {
            return response()->json([
                'success' => false,
                'message' => 'Data orang tua tidak ditemukan.',
            ], 404);
        }

        $year = $request->integer('year', now()->year);
        $month = $request->integer('month', now()->month);

        // Presensi bulan yang dipilih
        $kalender = Attendance::where('student_id', $student->id)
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

        // Presensi terbaru
        $latestAttendance = Attendance::with('rombel')
            ->where('student_id', $student->id)
            ->orderByDesc('tanggal')
            ->orderByDesc('jam')
            ->first();

        $presensiTerbaru = $latestAttendance ? [
            'tanggal' => $latestAttendance->tanggal,
            'status' => $latestAttendance->status,
            'jam' => $latestAttendance->jam,
            'keterangan' => $latestAttendance->keterangan,
            'lampiran' => $latestAttendance->lampiran,
            'rombel' => $latestAttendance->rombel ? [
                'id' => $latestAttendance->rombel->id,
                'nama' => $latestAttendance->rombel->name,
            ] : null,
        ] : null;

        // Presensi hari ini 
        $today = Attendance::where('student_id', $student->id)
            ->whereDate('tanggal', today())
            ->first();

        $presensiHariIni = $today ? [
            'id' => $today->id,
            'status' => $today->status,
            'jam' => $today->jam,
            'keterangan' => $today->keterangan,
            'lampiran' => $today->lampiran ? Storage::url($today->lampiran) : null,
        ] : null;

        $rombel = $student->rombel_id ? Rombel::find($student->rombel_id) : null;
        $presensiDibuka = $rombel && $rombel->is_active && !now()->isWeekend();

        // ===== Tugas & kuis yang belum dikerjakan =====
        $iso = fn ($v) => $v ? Carbon::parse($v)->toIso8601String() : null;

        $classes = TeacherClass::query()
            ->with('teacher.user')
            ->where('is_active', true)
            ->whereHas('students', fn ($q) => $q->where('students.id', $student->id))
            ->get()
            ->keyBy('id');

        $teacherOf = function ($classId) use ($classes) {
            $class = $classes->get($classId);
            $teacher = $classes->get($classId)?->teacher;
            $photo = $teacher?->photo ?? $teacher?->user?->photo;

            return [
                'subject_name' => $class ? trim(Str::before($class->name, ' - ')) : null,
                'teacher_name' => $teacher?->user?->name ?? $teacher?->name,
                'teacher_avatar' => $photo ? Storage::url($photo) : null,
            ];
        }; 

        $assignedToStudent = function ($query) use ($student) {
            $query->where('assign_to', 'all')
                ->orWhere(function ($selected) use ($student) {
                    $selected->where('assign_to', 'selected')
                        ->whereHas('students', fn ($s) => $s->where('students.id', $student->id));
                });
        };

        $notExpired = fn ($q) => $q->whereNull('deadline')->orWhere('deadline', '>=', now());

        $assignments = TeacherClassAssignment::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', true)
            ->where($assignedToStudent)
            ->where($notExpired)
            ->where(fn ($q) => $q->whereNull('start_at')->orWhere('start_at', '<=', now()))
            ->whereDoesntHave('submissions', fn ($q) => $q->where('student_id', $student->id))
            ->get();

        $quizzes = TeacherClassQuiz::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', true)
            ->where($assignedToStudent)
            ->where($notExpired)
            ->whereDoesntHave('attempts', fn ($q) => $q
                ->where('student_id', $student->id)
                ->whereNotNull('submitted_at'))
            ->with(['attempts' => fn ($q) => $q->where('student_id', $student->id)])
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
                'status' => 'assigned',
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
                'status' => $q->attempts->isNotEmpty() ? 'in_progress' : 'assigned',
            ], $teacherOf($q->teacher_class_id))))
            ->sortBy(fn ($t) => $t['deadline'] ?? '9999-12-31')
            ->take(10)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Data beranda siswa berhasil diambil.',
            'data' => [
                'siswa' => [
                    'id' => $student->id,
                    'nama' => $user->name,
                ],
                'periode' => [
                    'tahun' => $year,
                    'bulan' => $month,
                ],
                'kalender_kehadiran' => $kalender,
                'presensi_terbaru' => $presensiTerbaru,
                'presensi_hari_ini' => $presensiHariIni,
                'presensi_dibuka' => (bool) $presensiDibuka,
                'tugas' => $tugas,
            ],
        ]);
    }
}
