<?php

namespace App\Http\Controllers\Api\teacher;

use App\Http\Controllers\Controller;
use App\Models\LessonPeriod;
use App\Models\TeacherClass;
use App\Models\TeacherClassAssignment;
use App\Models\TeacherClassQuiz;
use App\Models\TeacherSchedule;
use Carbon\Carbon;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

class TeacherHomeController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $teacher = $user->teacher;

        if (!$teacher) {
            return response()->json([
                'success' => false,
                'message' => 'Data guru tidak ditemukan.',
            ], 404);
        }

        $today = Carbon::now();

        $hariMap = [
            'Monday'    => 'senin',
            'Tuesday'   => 'selasa',
            'Wednesday' => 'rabu',
            'Thursday'  => 'kamis',
            'Friday'    => 'jumat',
            'Saturday'  => 'sabtu',
            'Sunday'    => 'minggu',
        ];

        $hari = $hariMap[$today->format('l')];

        $schedules = TeacherSchedule::with([
            'rombel.schoolMajor.major',
            'schoolMapel.masterMapel',
            'lessonPeriodStart',
            'lessonPeriodEnd',
        ])
            ->where('teacher_id', $teacher->id)
            ->where('hari', $hari)
            ->get()
            ->sortBy(fn ($schedule) => $schedule->lessonPeriodStart?->jam_ke)
            ->values();

        // Ambil semua jam pelajaran sekali saja
        $allPeriods = LessonPeriod::where('school_id', $teacher->school_id)
            ->where('is_active', true)
            ->orderBy('jam_ke')
            ->get();

        $jadwal = collect();

        foreach ($schedules as $schedule) {
            $start = $schedule->lessonPeriodStart;
            $end = $schedule->lessonPeriodEnd;

            if (!$start || !$end) {
                continue;
            }

            $periods = $allPeriods->whereBetween('jam_ke', [$start->jam_ke, $end->jam_ke]);

            foreach ($periods as $period) {
                $jadwal->push([
                    'id' => $schedule->id,
                    'jam' => Carbon::parse($period->jam_mulai)->format('H:i')
                        . '–' .
                        Carbon::parse($period->jam_selesai)->format('H:i'),
                    'jam_ke' => $period->jam_ke,
                    'jenjang' => $schedule->rombel?->jenjang,
                    'jurusan' => $schedule->rombel?->schoolMajor->major->kode_jur,
                    'name' => $schedule->rombel?->name,
                    'mata_pelajaran' => $schedule->schoolMapel?->masterMapel?->name,
                ]);
            }
        };

        // ===== Draft tugas & kuis =====
        $classes = TeacherClass::query()
            ->where('teacher_id', $teacher->id)
            ->where('is_active', true)
            ->with('rombel.schoolMajor.major')
            ->get()
            ->keyBy('id');

        $kelasLabel = function ($classId) use ($classes) {
            $class = $classes->get($classId);
            $rombel = $class?->rombel;

            if (!$rombel) {
                return $class?->name;
            }

            return 'Kelas ' . trim(preg_replace('/\s+/', ' ',
                $rombel->jenjang . ' ' .
                ($rombel->schoolMajor?->major?->kode_jur ?? '') . ' ' .
                $rombel->name
            ));
        };

        $tipeSoal = [
            'multiple_choice' => 'PG',
            'multiple_choice_complex' => 'PG-J',
            'essay' => 'Uraian',
        ];

        $draftQuizzes = TeacherClassQuiz::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', false)
            ->with('questions:id,quiz_id,type')
            ->get()
            ->map(fn ($quiz) => [
                'id' => $quiz->id,
                'type' => 'quiz',
                'teacher_class_id' => $quiz->teacher_class_id,
                'judul' => $quiz->title ?: 'Kuis tanpa judul',
                'info_soal' => $quiz->questions->count() . ' Soal',
                'tipe_soal' => collect($tipeSoal)
                    ->filter(fn ($label, $type) => $quiz->questions->contains('type', $type))
                    ->values(),
                'kelas' => $kelasLabel($quiz->teacher_class_id),
                'updated_at' => $quiz->updated_at?->toIso8601String(),
            ]);

        $draftAssignments = TeacherClassAssignment::query()
            ->whereIn('teacher_class_id', $classes->keys())
            ->where('is_published', false)
            ->get()
            ->map(fn ($a) => [
                'id' => $a->id,
                'type' => 'assignment',
                'teacher_class_id' => $a->teacher_class_id,
                'judul' => $a->title,
                'info_soal' => Str::limit(
                    trim(preg_replace('/\s+/', ' ', strip_tags($a->description ?? ''))),
                    120
                ) ?: 'Tanpa deskripsi',
                'tipe_soal' => ['Praktik'],
                'kelas' => $kelasLabel($a->teacher_class_id),
                'updated_at' => $a->updated_at?->toIso8601String(),
            ]);

        $draftTugas = $draftQuizzes
            ->concat($draftAssignments)
            ->sortByDesc('updated_at')
            ->take(3)
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Data beranda guru berhasil diambil.',
            'data' => [
                'guru' => [
                    'id' => $teacher->id,
                    'nama' => $teacher->name,
                ],
                'hari' => $hari,
                'tanggal' => $today->format('Y-m-d'),
                'jadwal_mengajar' => $jadwal->values(),
                'draft_tugas' => $draftTugas,
            ],
        ]);
    }
}
