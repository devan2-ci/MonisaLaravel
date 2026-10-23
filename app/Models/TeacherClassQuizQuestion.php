<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassQuizQuestion extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_quiz_questions';

    protected $guarded = [];

    public function quiz()
    {
        return $this->belongsTo(TeacherClassQuiz::class, 'quiz_id');
    }

    public function options()
    {
        return $this->hasMany(TeacherClassQuizOption::class, 'question_id')->orderBy('order');
    }

    public function answers()
    {
        return $this->hasMany(TeacherClassQuizAnswer::class, 'question_id');
    }
}
