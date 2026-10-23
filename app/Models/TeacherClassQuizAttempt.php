<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassQuizAttempt extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_quiz_attempts';

    protected $guarded = [];

    public function quiz()
    {
        return $this->belongsTo(TeacherClassQuiz::class, 'quiz_id');
    }

    public function student()
    {
        return $this->belongsTo(Student::class, 'student_id');
    }

    public function answers()
    {
        return $this->hasMany(TeacherClassQuizAnswer::class, 'attempt_id');
    }
}
