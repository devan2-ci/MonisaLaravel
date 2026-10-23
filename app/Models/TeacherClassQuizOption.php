<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassQuizOption extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_quiz_options';

    protected $guarded = [];

    protected $casts = [
        'is_correct' => 'boolean',
    ];

    public function question()
    {
        return $this->belongsTo(TeacherClassQuizQuestion::class, 'question_id');
    }
}
