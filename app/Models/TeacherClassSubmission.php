<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassSubmission extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_submissions';

    protected $guarded = [];

    public function assignment()
    {
        return $this->belongsTo(TeacherClassAssignment::class, 'assignment_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class);
    }

    public function grader()
    {
        return $this->belongsTo(Teacher::class, 'graded_by');
    }

    public function files()
    {
        return $this->hasMany(TeacherClassSubmissionFile::class, 'submission_id');
    }
}
