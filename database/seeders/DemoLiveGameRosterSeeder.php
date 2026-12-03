<?php

namespace Database\Seeders;

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoLiveGameRosterSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $courseClass = CourseClass::firstOrCreate(
                ['class_code' => 'DEMO/QRUZZ-PLAY-A'],
                ['course_name' => 'Kelas Uji QRuzz', 'section' => 'A'],
            );

            foreach (['90000000000000000001' => 'Rani Demo', '90000000000000000002' => 'Dewa Demo', '90000000000000000003' => 'Ayu Demo'] as $nim => $name) {
                $student = Student::firstOrCreate(['nim' => $nim], ['name' => $name]);

                Enrollment::firstOrCreate(['course_class_id' => $courseClass->id, 'student_id' => $student->id]);
            }
        });
    }
}
