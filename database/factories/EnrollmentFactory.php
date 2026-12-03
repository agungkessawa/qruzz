<?php

namespace Database\Factories;

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'course_class_id' => CourseClass::factory(),
            'student_id' => Student::factory(),
        ];
    }
}
