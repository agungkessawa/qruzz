<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveStudentRequest;
use App\Models\Student;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class StudentController extends Controller
{
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');

        $students = Student::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->withCount('courseClasses')
            ->orderBy('name')
            ->orderBy('nim')
            ->paginate(20)
            ->withQueryString();

        return view('students.index', compact('students', 'archived'));
    }

    public function create(): View
    {
        return view('students.form', ['student' => new Student]);
    }

    public function store(SaveStudentRequest $request): RedirectResponse
    {
        return $this->save($request, new Student);
    }

    public function edit(Student $student): View
    {
        return view('students.form', compact('student'));
    }

    public function update(SaveStudentRequest $request, Student $student): RedirectResponse
    {
        return $this->save($request, $student);
    }

    public function destroy(Student $student): RedirectResponse
    {
        $student->delete();

        return to_route('students.index')->with('status', 'Mahasiswa diarsipkan.');
    }

    public function restore(Student $student): RedirectResponse
    {
        $student->restore();

        return to_route('students.index')->with('status', 'Mahasiswa dipulihkan.');
    }

    private function save(SaveStudentRequest $request, Student $student): RedirectResponse
    {
        try {
            $student->fill($request->validated())->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['nim' => $request->messages()['nim.unique']]);
        }

        return to_route('students.index')->with('status', 'Mahasiswa disimpan.');
    }
}
