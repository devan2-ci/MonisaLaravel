<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassTopic extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_topics';

    protected $guarded = [];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function teacherClass()
    {
        return $this->belongsTo(TeacherClass::class, 'teacher_class_id');
    }

    public function materials()
    {
        return $this->hasMany(TeacherClassMaterial::class, 'topic_id');
    }

    public function assignments()
    {
        return $this->hasMany(TeacherClassAssignment::class, 'topic_id');
    }

    public function quizzes()
    {
        return $this->hasMany(TeacherClassQuiz::class, 'topic_id');
    }
}
