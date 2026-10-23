<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassMaterialFile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_material_files';

    protected $guarded = [];

    public function material()
    {
        return $this->belongsTo(TeacherClassMaterial::class, 'teacher_class_material_id');
    }
}
