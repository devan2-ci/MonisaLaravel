<?php

namespace App\Http\Controllers\Api\student\kelas;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\TeacherClass;
use App\Models\TeacherClassMaterial;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class StudentClassMaterialController extends Controller
{
     /**
     * Mengambil data siswa yang sedang login.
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
     * Memastikan siswa sudah bergabung dengan kelas digital.
     */
    private function getJoinedClass(Student $student, int $classId): TeacherClass 
    {
        $teacherClass = TeacherClass::query()
            ->whereKey($classId)
            ->whereHas('students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->first();

        if (!$teacherClass) {
            abort(response()->json([
                'success' => false,
                'message' => 'Kelas tidak ditemukan atau kamu belum bergabung dengan kelas ini.',
            ], 404));
        }

        return $teacherClass;
    }

    /**
     * Format data file materi.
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
     * Format data materi.
     */
    private function formatMaterial(TeacherClassMaterial $material): array 
    {
        return [
            'id' => $material->id,
            'teacher_class_id' => $material->teacher_class_id,
            'title' => $material->title,
            'description' => $material->description,
            'order' => $material->order,
            'is_published' => (bool) $material->is_published,
            'created_at' => $material->created_at,
            'updated_at' => $material->updated_at,
            'files' => $this->formatFiles($material->files),
        ];
    }

    /**
     * GET /api/student/materials
     *
     * Menampilkan seluruh materi yang dipublikasikan
     * dari kelas digital yang diikuti siswa.
     */
    public function index(Request $request)
    {
        $student = $this->getStudent($request);

        $materials = TeacherClassMaterial::query()
            ->where('is_published', true)
            ->whereHas('teacherClass.students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->with([
                'files',
                'teacherClass',
            ])
            ->latest()
            ->get();

        $data = $materials->map(function ($material) {
            $item = $this->formatMaterial($material);

            $item['class'] = [
                'id' => $material->teacherClass->id,
                'name' => $material->teacherClass->name,
            ];

            return $item;
        })->values();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar materi.',
            'data' => $data,
        ]);
    }

    /**
     * GET /api/student/classes/{classId}/materials
     *
     * Menampilkan materi dari satu kelas yang diikuti siswa.
     */
    public function indexByClass(
        Request $request,
        int $classId
    ) {
        $student = $this->getStudent($request);

        $teacherClass = $this->getJoinedClass(
            $student,
            $classId
        );

        $materials = $teacherClass->materials()
            ->where('is_published', true)
            ->with('files')
            ->orderBy('order')
            ->orderBy('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar materi kelas.',
            'data' => [
                'class' => [
                    'id' => $teacherClass->id,
                    'name' => $teacherClass->name,
                ],
                'materials' => $materials
                    ->map(fn ($material) => $this->formatMaterial($material))
                    ->values(),
            ],
        ]);
    }

    /**
     * GET /api/student/materials/{materialId}
     *
     * Menampilkan detail materi.
     */
    public function show(Request $request, int $materialId) 
    {
        $student = $this->getStudent($request);

        $material = TeacherClassMaterial::query()
            ->whereKey($materialId)
            ->where('is_published', true)
            ->whereHas('teacherClass.students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->with(['files', 'teacherClass',])
            ->first();

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Materi tidak ditemukan atau kamu tidak memiliki akses.',
            ], 404);
        }

        $data = $this->formatMaterial($material);

        $data['class'] = [
            'id' => $material->teacherClass->id,
            'name' => $material->teacherClass->name,
        ];

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail materi.',
            'data' => $data,
        ]);
    }
}
