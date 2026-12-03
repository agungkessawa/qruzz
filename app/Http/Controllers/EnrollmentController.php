<?php

namespace App\Http\Controllers;

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EnrollmentController extends Controller
{
    public function store(Request $request, CourseClass $courseClass): RedirectResponse
    {
        $data = $request->validate(
            ['nim' => ['required', 'string', 'max:32', 'regex:/\A[0-9]+\z/']],
            ['nim.*' => 'Masukkan NIM mahasiswa berupa angka (maksimal 32 digit).'],
        );

        $student = Student::where('nim', $data['nim'])->first();

        if ($student === null) {
            throw ValidationException::withMessages(['nim' => 'NIM tidak ditemukan dalam daftar mahasiswa aktif.']);
        }

        Enrollment::updateOrCreate(
            ['course_class_id' => $courseClass->id, 'student_id' => $student->id],
            ['ended_at' => null],
        );

        return to_route('classes.show', $courseClass)->with('status', 'Mahasiswa terdaftar di kelas ini.');
    }

    public function destroy(CourseClass $courseClass, Student $student): RedirectResponse
    {
        Enrollment::where('course_class_id', $courseClass->id)
            ->where('student_id', $student->id)
            ->whereNull('ended_at')
            ->update(['ended_at' => now()]);

        return to_route('classes.show', $courseClass)->with('status', 'Mahasiswa dikeluarkan dari kelas ini.');
    }
}
