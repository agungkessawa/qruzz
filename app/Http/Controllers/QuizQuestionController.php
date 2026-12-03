<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveQuizQuestionRequest;
use App\Models\QuizQuestion;
use App\Models\QuizTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class QuizQuestionController extends Controller
{
    public function create(QuizTemplate $quiz): View
    {
        return view('quizzes.questions.form', ['quiz' => $quiz, 'question' => new QuizQuestion]);
    }

    public function store(SaveQuizQuestionRequest $request, QuizTemplate $quiz): RedirectResponse
    {
        return $this->save($request, $quiz);
    }

    public function edit(QuizTemplate $quiz, QuizQuestion $question): View
    {
        return view('quizzes.questions.form', compact('quiz', 'question'));
    }

    public function update(SaveQuizQuestionRequest $request, QuizTemplate $quiz, QuizQuestion $question): RedirectResponse
    {
        return $this->save($request, $quiz, $question);
    }

    public function destroy(QuizTemplate $quiz, QuizQuestion $question): RedirectResponse
    {
        $image = DB::transaction(function () use ($quiz, $question): ?string {
            $lockedQuiz = $this->lockQuiz($quiz);
            $storedQuestion = $lockedQuiz->questions()->findOrFail($question->id);
            $storedQuestion->delete();

            return $storedQuestion->image_path;
        }, attempts: 3);

        if ($image !== null) {
            Storage::disk('local')->delete($image);
        }

        return to_route('quizzes.show', $quiz)->with('status', 'Pertanyaan dihapus.');
    }

    public function move(Request $request, QuizTemplate $quiz, QuizQuestion $question): RedirectResponse
    {
        $data = $request->validate(['direction' => ['required', Rule::in(['up', 'down'])]]);

        DB::transaction(function () use ($quiz, $question, $data): void {
            $lockedQuiz = $this->lockQuiz($quiz);
            $storedQuestion = $lockedQuiz->questions()->findOrFail($question->id);
            $moveUp = $data['direction'] === 'up';
            $neighbor = $lockedQuiz->questions()
                ->where('position', $moveUp ? '<' : '>', $storedQuestion->position)
                ->orderBy('position', $moveUp ? 'desc' : 'asc')
                ->first();

            if ($neighbor === null) {
                return;
            }

            $position = $storedQuestion->position;
            $neighborPosition = $neighbor->position;

            // Position zero frees the original slot during the swap.
            $storedQuestion->update(['position' => 0]);
            $neighbor->update(['position' => $position]);
            $storedQuestion->update(['position' => $neighborPosition]);
        }, attempts: 3);

        return to_route('quizzes.show', $quiz)->with('status', 'Urutan pertanyaan disimpan.');
    }

    public function image(QuizTemplate $quiz, QuizQuestion $question): StreamedResponse
    {
        $disk = Storage::disk('local');
        abort_if($question->image_path === null || ! $disk->exists($question->image_path), 404);

        return $disk->response($question->image_path, headers: [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function save(SaveQuizQuestionRequest $request, QuizTemplate $quiz, ?QuizQuestion $question = null): RedirectResponse
    {
        $data = $request->questionAttributes();
        $removeImage = $request->boolean('remove_image');
        $disk = Storage::disk('local');
        $newImage = $request->file('image')?->store('quiz-questions', 'local');

        if ($newImage === false) {
            throw ValidationException::withMessages(['image' => 'Gambar gagal disimpan. Coba unggah kembali.']);
        }

        try {
            $previousImage = DB::transaction(function () use ($quiz, $question, $data, $removeImage, $newImage): ?string {
                $lockedQuiz = $this->lockQuiz($quiz);
                $storedQuestion = $question === null ? null : $lockedQuiz->questions()->findOrFail($question->id);
                $currentImage = $storedQuestion?->image_path;
                $imagePath = $removeImage ? null : $newImage ?? $currentImage;

                if ($imagePath !== null && $data['image_alt'] === null) {
                    throw ValidationException::withMessages(['image_alt' => 'Deskripsi gambar wajib diisi.']);
                }

                $attributes = [...$data, 'image_path' => $imagePath, 'image_alt' => $imagePath === null ? null : $data['image_alt']];

                if ($storedQuestion === null) {
                    $lockedQuiz->questions()->create([...$attributes, 'position' => $lockedQuiz->questions()->max('position') + 1]);
                } else {
                    $storedQuestion->update($attributes);
                }

                return $currentImage === $imagePath ? null : $currentImage;
            }, attempts: 3);
        } catch (Throwable $exception) {
            if ($newImage !== null) {
                $disk->delete($newImage);
            }

            throw $exception;
        }

        if ($previousImage !== null) {
            $disk->delete($previousImage);
        }

        return to_route('quizzes.show', $quiz)->with('status', 'Pertanyaan disimpan.');
    }

    private function lockQuiz(QuizTemplate $quiz): QuizTemplate
    {
        return QuizTemplate::query()->lockForUpdate()->findOrFail($quiz->id);
    }
}
