<?php

namespace App\Http\Controllers\Api\teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherClass;
use Illuminate\Http\Request;

class TeacherClassContentController extends Controller
{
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
                        'name' => $teacherClass->rombel->jenjang . ' ' . $teacherClass->rombel->schoolMajor->major->kode_jur . ' ' . $teacherClass->rombel->name,
                    ] : null,

                'description' => $teacherClass->description,
                'tahun_ajaran' => $teacherClass->tahun_ajaran,
                'join_code' => $teacherClass->join_code,
                'is_active' => (bool) $teacherClass->is_active,
                'topics' => $topics,
            ],
        ]);
    }
}
