<?php

namespace App\Models;

use Database\Factories\CourseClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['class_code', 'course_name', 'section', 'lecturer_name'])]
class CourseClass extends Model
{
    /** @use HasFactory<CourseClassFactory> */
    use HasFactory, SoftDeletes;

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'enrollments')->wherePivotNull('ended_at');
    }
}
