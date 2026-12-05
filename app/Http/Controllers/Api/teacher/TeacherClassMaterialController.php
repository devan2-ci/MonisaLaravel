<?php

namespace App\Http\Controllers\Api\teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherClass;
use App\Models\TeacherClassMaterial;
use App\Models\TeacherClassTopic;
use App\Notifications\MonisaNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class TeacherClassMaterialController extends Controller
{
    /**
     * Memastikan kelas merupakan milik guru yang login.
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

        $teacherClass = TeacherClass::where('id', $classId)->where('teacher_id', $teacher->id)->first();

        if (!$teacherClass) {
            abort(response()->json([
                'success' => false,
                'message' => 'Kelas digital tidak ditemukan atau bukan milik Anda.',
            ], 404));
        }

        return $teacherClass;
    }

    /**
     * Kirim notifikasi materi baru kepada seluruh siswa yang tergabung dalam Class Digital.
     */
    private function notifyStudentsAboutMaterial(TeacherClass $teacherClass, TeacherClassMaterial $material) 
    {
        $students = $teacherClass->students()
            ->with('user')
            ->get();

        $teacher = $teacherClass->teacher;
        $teacherName = $teacher?->user?->name ?? 'Guru';

        foreach ($students as $student) {
            if (!$student->user) {
                continue;
            }

            $student->user->notify(new MonisaNotification([
                'type' => 'material_published',
                'title' => 'Materi Baru Tersedia!',
                'message' => "{$teacherName} telah membagikan materi {$material->title} di kelas {$teacherClass->name}.",

                'actor' => [
                    'name' => $teacherName,
                    'photo' => $teacher?->user?->photo
                        ? Storage::url($teacher->user->photo)
                        : null,
                ],

                'context' => [
                    'teacher_class_id' => $teacherClass->id,
                    'class_name' => $teacherClass->name,
                    'material_id' => $material->id,
                    'activity_name' => $material->title,
                ],

                'action' => [
                    'screen' => 'material_detail',
                    'teacher_class_id' => $teacherClass->id,
                    'material_id' => $material->id,
                ],
            ]));
        }
    }

    private function getTopic(Request $request, int $classId, int $topicId) 
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $topic = $teacherClass->topics()
            ->find($topicId);

        if (!$topic) {
            abort(response()->json([
                'success' => false,
                'message' => 'Bab tidak ditemukan.',
            ], 404));
        }

        return $topic;
    }

    /**
     * Format response materi.
     */
    private function formatMaterial($material)
    {
        return [
            'id' => $material->id,
            'teacher_class_id' => $material->teacher_class_id,
            'teacher' => $material->teacherClass->teacher?->user ? [
                'id' => $material->teacherClass->teacher->id,
                'name' => $material->teacherClass->teacher->user->name,
                'photo' => $material->teacherClass->teacher->user->photo
                    ? Storage::url($material->teacherClass->teacher->user->photo)
                    : null,
            ] : null,
            'topic' => $material->topic ? [
                'id' => $material->topic->id,
                'name' => $material->topic->name,
            ] : null,
            'title' => $material->title,
            'description' => $material->description,
            'is_published' => $material->is_published,
            'created_at' => $material->created_at,

            'files' => $material->files->map(function ($file) {
                return [
                    'id' => $file->id,
                    'original_name' => $file->original_name,
                    'file_path' => $file->file_path,
                    'url' => Storage::url($file->file_path),
                    'mime_type' => $file->mime_type,
                    'file_size' => $file->file_size,
                ];
            })->values(),
        ];
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request, int $classId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId,
        );

        $materials = $teacherClass->materials()
            ->with('files','topic')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar materi.',
            'data' => [
                'teacher_class' => [
                    'id' => $teacherClass->id,
                    'name' => $teacherClass->name,
                    'join_code' => $teacherClass->join_code,
                ],

                'materials' => $materials->map(function ($material) {
                    return $this->formatMaterial($material);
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
            $classId,
        );

        $validated = $request->validate([
            'topic_id' => 'required|integer|exists:teacher_class_topics,id',
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'is_published' => 'nullable|boolean',
            'files' => 'nullable|array|max:3',
            'files.*' => 'file|max:20480|mimes:pdf',
        ]);

        $topic = TeacherClassTopic::where('id', $validated['topic_id'])
            ->where('teacher_class_id', $teacherClass->id)
            ->first();

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Topik tidak ditemukan atau bukan bagian dari kelas ini.',
            ], 404);
        }

        $material = TeacherClassMaterial::create([
            'teacher_class_id' => $teacherClass->id,
            'topic_id' => $topic->id,
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'is_published' => $validated['is_published'] ?? false,
        ]);

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $path = $file->store(
                    'teacher-class-materials/' . $material->id,
                    'public'
                );

                $material->files()->create([
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        if ($material->is_published) {
            $this->notifyStudentsAboutMaterial(
                $teacherClass,
                $material
            );
        }

        $material->load('files', 'topic');

        return response()->json([
            'success' => true,
            'message' => $material->is_published
                ? 'Materi berhasil dipublikasikan.'
                : 'Materi berhasil disimpan sebagai draft.',
            'data' => $this->formatMaterial($material),
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $classId, int $material)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $material = $teacherClass->materials()->with('files')->find($material);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Materi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail materi.',
            'data' => $this->formatMaterial($material),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $classId, int $materialId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId,
        );

        $material = $teacherClass->materials()->find($materialId);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Materi tidak ditemukan.',
            ], 404);
        }

        $messages = [
            'files.max' => 'Maksimal 3 file untuk setiap materi.',
            'files.*.mimes' => 'File materi harus berformat PDF.',
            'files.*.max' => 'Ukuran file maksimal 20 MB.',
        ];

        $validated = $request->validate([
            'topic_id' => 'required|integer|exists:teacher_class_topics,id',
            'title' => 'sometimes|required|string|max:255',
            'description' => 'sometimes|nullable|string',
            'is_published' => 'sometimes|boolean',
            'files' => 'nullable|array|max:3',
            'files.*' => 'file|max:20480|mimes:pdf',
        ], $messages);

        if (isset($validated['topic_id'])) {
            $topic = TeacherClassTopic::where('id', $validated['topic_id'])
                ->where('teacher_class_id', $teacherClass->id)
                ->first();

            if (!$topic) {
                return response()->json([
                    'success' => false,
                    'message' => 'Topik tidak ditemukan atau bukan bagian dari kelas ini.',
                ], 404);
            }
        }

        $newFileCount = $request->hasFile('files') ? count($request->file('files')) : 0;

        if ($material->files()->count() + $newFileCount > 3) {
            return response()->json([
                'success' => false,
                'message' => 'Maksimal 3 file untuk setiap materi.',
            ], 422);
        }

        $wasPublished = $material->is_published;

        $material->update([
            'topic_id' => $validated['topic_id'] ?? $material->topic_id,
            'title' => $validated['title'] ?? $material->title,
            'description' => array_key_exists('description', $validated) ? $validated['description'] : $material->description,
            'is_published' => $validated['is_published'] ?? $material->is_published,
        ]);

        if ($request->hasFile('files')) {
            foreach ($request->file('files') as $file) {
                $path = $file->store(
                    'teacher-class-materials/' . $material->id,
                    'public'
                );

                $material->files()->create([
                    'original_name' => $file->getClientOriginalName(),
                    'file_path' => $path,
                    'mime_type' => $file->getMimeType(),
                    'file_size' => $file->getSize(),
                ]);
            }
        }

        // Kirim notifikasi jika status berubah draft -> published.
        if (!$wasPublished && $material->is_published) {
            $this->notifyStudentsAboutMaterial(
                $teacherClass,
                $material
            );
        }

        $material->load('files');

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil diperbarui.',
            'data' => $this->formatMaterial($material),
        ]);
    }

    /**
     * Publish materi
     */
    public function publish(Request $request, int $classId, int $materialId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId,
        );

        $material = $teacherClass->materials()
            ->find($materialId);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Materi tidak ditemukan.',
            ], 404);
        }

        $wasPublished = $material->is_published;

        $material->update([
            'is_published' => true,
        ]);

        if (!$wasPublished) {
            $this->notifyStudentsAboutMaterial(
                $teacherClass,
                $material
            );
        }

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil dipublikasikan.',
            'data' => $this->formatMaterial(
                $material->load('files')
            ),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $classId, int $materialId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId,
        );

        $material = $teacherClass->materials()->with('files')->find($materialId);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Materi tidak ditemukan.',
            ], 404);
        }

        foreach ($material->files as $file) {
            Storage::disk('public')->delete($file->file_path);

            $file->delete();
        }

        $material->delete();

        return response()->json([
            'success' => true,
            'message' => 'Materi berhasil dihapus.',
        ]);
    }

    /**
     * Hapus satu file materi.
     */
    public function destroyFile(Request $request, int $classId, int $materialId, int $fileId) 
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $material = $teacherClass->materials()
            ->find($materialId);

        if (!$material) {
            return response()->json([
                'success' => false,
                'message' => 'Materi tidak ditemukan.',
            ], 404);
        }

        $file = $material->files()
            ->where('id', $fileId)
            ->first();

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'File materi tidak ditemukan.',
            ], 404);
        }

        /**
         * Hapus file fisik.
         */
        Storage::disk('public')
            ->delete($file->file_path);

        /**
         * Hapus record file.
         */
        $file->delete();

        return response()->json([
            'success' => true,
            'message' => 'File materi berhasil dihapus.',
        ]);
    }
    
}
