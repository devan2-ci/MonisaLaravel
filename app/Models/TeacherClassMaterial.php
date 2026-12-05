<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassMaterial extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_materials';

    protected $guarded = [];

    protected $casts = [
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

    public function files()
    {
        return $this->hasMany(TeacherClassMaterialFile::class, 'teacher_class_material_id');
    }
}
