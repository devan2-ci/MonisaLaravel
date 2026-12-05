<?php

namespace App\Http\Controllers\Api\parent\kelas;

use App\Http\Controllers\Controller;
use App\Models\TeacherClassAssignment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ParentClassAssignmentController extends Controller
{
    private function getChild(Request $request, int $studentId)
    {
        $guardian = $request->user()?->guardian;

        if (!$guardian) {
            abort(403, 'Akun ini bukan akun orang tua/wali.');
        }

        $student = $guardian->students;

        if (!$student || (int) $student->id !== $studentId) {
            abort(404, 'Anak tidak ditemukan atau tidak terhubung dengan akun ini.');
        }

        return $student;
    }

    private function formatFiles($files)
    {
        return $files->map(function ($file) {
            return [
                'id' => $file->id,
                'original_name' => $file->original_name,
                'url' => Storage::url($file->file_path),
                'mime_type' => $file->mime_type,
                'file_size' => $file->file_size,
            ];
        })->values();
    }

    /**
     * GET /api/parent/children/{studentId}/assignments/{assignmentId}
     */
    public function show(Request $request, int $studentId, int $assignmentId) 
    {
        $student = $this->getChild($request, $studentId);

        $assignment = TeacherClassAssignment::query()
            ->where('is_published', true)
            ->whereKey($assignmentId)
            ->whereHas('teacherClass.students', function ($query) use ($student) {
                $query->where('students.id', $student->id);
            })
            ->where(function ($query) use ($student) {
                $query->where('assign_to', 'all')
                    ->orWhere(function ($query) use ($student) {
                        $query->where('assign_to', 'selected')
                            ->whereHas('students', function ($students) use ($student) {
                                $students->where('students.id', $student->id);
                            });
                    });
            })
            ->with([
                'teacherClass.schoolMapel.masterMapel',
                'files',
                'submissions' => function ($query) use ($student) {
                    $query->where('student_id', $student->id)
                        ->with('files');
                },
            ])
            ->firstOrFail();

        $submission = $assignment->submissions->first();
        $photo = $student->photo ?? $student->user?->photo;

        return response()->json([
            'success' => true,
            'message' => 'Detail tugas anak berhasil diambil.',
            'data' => [
                'student' => [
                    'id' => $student->id,
                    'name' => $student->user?->name,
                    'photo' => $photo ? Storage::url($photo) : null,
                ],
                'assignment' => [
                    'id' => $assignment->id,
                    'title' => $assignment->title,
                    'description' => $assignment->description,
                    'class_id' => $assignment->teacher_class_id,
                    'class_name' => $assignment->teacherClass?->name,
                    'subject' => $assignment->teacherClass?->schoolMapel?->masterMapel?->name,
                    'start_at' => $assignment->start_at,
                    'deadline' => $assignment->deadline,
                    'max_score' => $assignment->max_score,
                    'files' => $this->formatFiles($assignment->files),
                ],
                'submission' => $submission ? [
                    'id' => $submission->id,
                    'status' => $submission->status,
                    'submitted_at' => $submission->submitted_at,
                    'score' => $submission->score,
                    'feedback' => $submission->feedback,
                    'graded_at' => $submission->graded_at,
                    'files' => $this->formatFiles($submission->files),
                ] : null,
            ],
        ]);
    }
}
