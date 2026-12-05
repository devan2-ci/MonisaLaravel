<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassQuizAnswer extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_quiz_answers';

    protected $guarded = [];

    protected $casts = [
        'selected_option_ids' => 'array',
    ];

    public function attempt()
    {
        return $this->belongsTo(TeacherClassQuizAttempt::class, 'attempt_id');
    }

    public function question()
    {
        return $this->belongsTo(TeacherClassQuizQuestion::class, 'question_id');
    }
}
