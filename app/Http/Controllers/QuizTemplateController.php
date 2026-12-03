<?php

namespace App\Http\Controllers;

use App\Models\QuizTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuizTemplateController extends Controller
{
    public function index(Request $request): View
    {
        $archived = $request->boolean('archived');
        $quizzes = QuizTemplate::query()
            ->when($archived, fn ($query) => $query->onlyTrashed())
            ->withCount('questions')
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('quizzes.index', compact('quizzes', 'archived'));
    }

    public function create(): View
    {
        return view('quizzes.form', ['quiz' => new QuizTemplate]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, new QuizTemplate);
    }

    public function show(QuizTemplate $quiz): View
    {
        $questions = $quiz->questions()->orderBy('position')->get();

        return view('quizzes.show', compact('quiz', 'questions'));
    }

    public function edit(QuizTemplate $quiz): View
    {
        return view('quizzes.form', compact('quiz'));
    }

    public function update(Request $request, QuizTemplate $quiz): RedirectResponse
    {
        return $this->save($request, $quiz);
    }

    public function destroy(QuizTemplate $quiz): RedirectResponse
    {
        $quiz->delete();

        return to_route('quizzes.index')->with('status', 'Template kuis diarsipkan.');
    }

    public function restore(QuizTemplate $quiz): RedirectResponse
    {
        $quiz->restore();

        return to_route('quizzes.show', $quiz)->with('status', 'Template kuis dipulihkan.');
    }

    private function save(Request $request, QuizTemplate $quiz): RedirectResponse
    {
        $data = $request->validate(
            ['title' => ['required', 'string', 'max:150']],
            ['title.*' => 'Masukkan judul kuis hingga 150 karakter.'],
        );

        if (! $quiz->exists) {
            $quiz->created_by = $request->user()->id;
        }

        $quiz->fill($data)->save();

        return to_route('quizzes.show', $quiz)->with('status', 'Template kuis disimpan.');
    }
}
