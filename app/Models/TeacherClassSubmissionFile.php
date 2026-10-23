<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class TeacherClassSubmissionFile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'teacher_class_submission_files';

    protected $guarded = [];

    public function submission()
    {
        return $this->belongsTo(TeacherClassSubmission::class, 'submission_id');
    }
}
