<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCourseClassRequest;
use App\Models\CourseClass;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CourseClassController extends Controller
{
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');

        $courseClasses = CourseClass::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->withCount('students')
            ->orderBy('class_code')
            ->paginate(20)
            ->withQueryString();

        return view('classes.index', compact('courseClasses', 'archived'));
    }

    public function create(): View
    {
        return view('classes.form', ['courseClass' => new CourseClass]);
    }

    public function store(SaveCourseClassRequest $request): RedirectResponse
    {
        return $this->save($request, new CourseClass);
    }

    public function show(CourseClass $courseClass): View
    {
        $students = $courseClass->students()->orderBy('name')->orderBy('nim')->paginate(35);

        return view('classes.show', compact('courseClass', 'students'));
    }

    public function edit(CourseClass $courseClass): View
    {
        return view('classes.form', compact('courseClass'));
    }

    public function update(SaveCourseClassRequest $request, CourseClass $courseClass): RedirectResponse
    {
        return $this->save($request, $courseClass);
    }

    public function destroy(CourseClass $courseClass): RedirectResponse
    {
        $courseClass->delete();

        return to_route('classes.index')->with('status', 'Kelas diarsipkan.');
    }

    public function restore(CourseClass $courseClass): RedirectResponse
    {
        $courseClass->restore();

        return to_route('classes.show', $courseClass)->with('status', 'Kelas dipulihkan.');
    }

    private function save(SaveCourseClassRequest $request, CourseClass $courseClass): RedirectResponse
    {
        try {
            $courseClass->fill($request->validated())->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['class_code' => $request->messages()['class_code.unique']]);
        }

        return to_route('classes.show', $courseClass)->with('status', 'Kelas disimpan.');
    }
}
