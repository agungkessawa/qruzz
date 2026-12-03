<?php

namespace Database\Seeders;

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Seeder;

class DemoRosterSeeder extends Seeder
{
    public function run(): void
    {
        $classes = CourseClass::factory()->count(2)->create();
        $student = Student::factory()->create();

        foreach ($classes as $courseClass) {
            Enrollment::factory()->create([
                'course_class_id' => $courseClass->id,
                'student_id' => $student->id,
            ]);
        }
    }
}
