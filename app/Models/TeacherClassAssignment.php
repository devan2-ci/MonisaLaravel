<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassAssignment extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_assignments';

    protected $guarded = [];

    protected $casts = [
        'deadline' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function teacherClass()
    {
        return $this->belongsTo(TeacherClass::class, 'teacher_class_id');
    }

    public function files()
    {
        return $this->hasMany(TeacherClassAssignmentFile::class, 'assignment_id');
    }

    public function submissions()
    {
        return $this->hasMany(TeacherClassSubmission::class, 'assignment_id');
    }

    public function topic()
    {
        return $this->belongsTo(TeacherClassTopic::class, 'topic_id');
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'teacher_class_assignment_students','assignment_id', 'student_id')->withTimestamps();
    }
}
