<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassQuiz extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_quizzes';

    protected $guarded = [];

    protected $casts = [
        'deadline' => 'datetime',
        'is_published' => 'boolean',
    ];

    public function teacherClass()
    {
        return $this->belongsTo(TeacherClass::class, 'teacher_class_id');
    }

    public function topic()
    {
        return $this->belongsTo(TeacherClassTopic::class, 'topic_id');
    }

    public function questions()
    {
        return $this->hasMany(TeacherClassQuizQuestion::class, 'quiz_id')->orderBy('order');
    }

    public function students()
    {
        return $this->belongsToMany(Student::class, 'teacher_class_quiz_students', 'quiz_id', 'student_id')->withTimestamps();
    }

    public function attempts()
    {
        return $this->hasMany(TeacherClassQuizAttempt::class, 'quiz_id');
    }
}
