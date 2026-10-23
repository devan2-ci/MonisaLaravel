<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassAssignmentFile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_assignment_files';

    protected $guarded = [];

    public function assignment()
    {
        return $this->belongsTo(TeacherClassAssignment::class, 'assignment_id');
    }
}
