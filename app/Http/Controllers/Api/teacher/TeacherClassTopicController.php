<?php

namespace App\Http\Controllers\Api\teacher;

use App\Http\Controllers\Controller;
use App\Models\TeacherClass;
use Illuminate\Http\Request;

class TeacherClassTopicController extends Controller
{
    private function getTeacherClass(Request $request, int $classId)
    {
        $teacher = $request->user()->teacher;

        if (!$teacher) {
            abort(response()->json([
                'success' => false,
                'message' => 'Akun ini bukan akun guru.',
            ], 403));
        }

        $teacherClass = TeacherClass::where('id', $classId)
            ->where('teacher_id', $teacher->id)
            ->first();
        
        if (!$teacherClass) {
            abort(response()->json([
                'success' => false,
                'message' => 'Kelas digital tidak ditemukan atau bukan milik Anda.',
            ], 404));
        }

        return $teacherClass;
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

        $topics = $teacherClass->topics()
            ->withCount([
                'materials',
                'assignments',
            ])
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil daftar bab.',
            'data' => [
                'teacher_class' => [
                    'id' => $teacherClass->id,
                    'name' => $teacherClass->name,
                ],
                'topics' => $topics,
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
            'name' => 'required|string|max:255',
        ]);

        $topic = $teacherClass->topics()->create([
            'name' => $validated['name'],
            'is_active' => true,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Bab berhasil ditambahkan.',
            'data' => $topic,
        ], 201);
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, int $classId, int $topicId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $topic = $teacherClass->topics()
            ->with([
                'materials.files',
                'assignments.files',
            ])
            ->find($topicId);

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Bab tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Berhasil mengambil detail bab.',
            'data' => $topic,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, int $classId, int $topicId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $topic = $teacherClass->topics()->find($topicId);

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Bab tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'sometimes|required|string|max:255',
            'is_active' => 'sometimes|boolean',
        ]);

        $topic->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Bab berhasil diperbarui.',
            'data' => $topic->fresh(),
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, int $classId, int $topicId)
    {
        $teacherClass = $this->getTeacherClass(
            $request,
            $classId
        );

        $topic = $teacherClass->topics()->find($topicId);

        if (!$topic) {
            return response()->json([
                'success' => false,
                'message' => 'Bab tidak ditemukan.',
            ], 404);
        }

        $topic->delete();

        return response()->json([
            'success' => true,
            'message' => 'Bab berhasil dihapus.',
        ]);
    }
}
