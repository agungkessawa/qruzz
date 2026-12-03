<?php

use App\Models\QuizQuestion;
use App\Models\QuizTemplate;
use App\Models\User;
use Database\Seeders\DemoQuizSeeder;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

/** @return array<string, string> */
function quizQuestionInput(): array
{
    return [
        'prompt' => 'Manakah bahasa yang biasa digunakan untuk memberi gaya pada halaman web?',
        'option_a' => 'PHP',
        'option_b' => 'SQL',
        'option_c' => 'CSS',
        'option_d' => 'Python',
        'correct_option' => 'C',
        'duration_seconds' => '25',
    ];
}

test('an admin can open the quiz editor and create a reusable template', function () {
    $admin = User::factory()->admin()->create();
    $this->actingAs($admin);

    $this->get(route('classes.index'))->assertOk()->assertSee('Kuis');
    $this->get(route('quizzes.index'))->assertOk()->assertSee('Buat template');
    $this->get(route('quizzes.create'))->assertOk()->assertSee('Judul kuis');

    $response = $this->post(route('quizzes.store'), ['title' => 'Dasar Pemrograman Web']);

    $quiz = QuizTemplate::where('title', 'Dasar Pemrograman Web')->sole();
    $response->assertRedirectToRoute('quizzes.show', $quiz);
    expect($quiz->created_by)->toBe($admin->id);
    $this->get(route('quizzes.show', $quiz))->assertOk()->assertSee('Tambah pertanyaan')->assertSee('Belum ada pertanyaan');
});

test('a template title can be edited without affecting its questions', function () {
    $quiz = QuizTemplate::factory()->create();
    $question = QuizQuestion::factory()->create(['quiz_template_id' => $quiz->id]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('quizzes.edit', $quiz))->assertOk()->assertSee($quiz->title);
    $this->patch(route('quizzes.update', $quiz), ['title' => 'Judul Diperbarui'])->assertRedirectToRoute('quizzes.show', $quiz);

    $this->assertDatabaseHas('quiz_templates', ['id' => $quiz->id, 'title' => 'Judul Diperbarui']);
    $this->assertModelExists($question);
});

test('an archived template can be restored with its questions', function () {
    $quiz = QuizTemplate::factory()->create();
    $question = QuizQuestion::factory()->create(['quiz_template_id' => $quiz->id]);
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('quizzes.destroy', $quiz))->assertRedirectToRoute('quizzes.index');
    $this->get(route('quizzes.show', $quiz))->assertNotFound();
    $this->get(route('quizzes.index', ['archived' => 1]))->assertOk()->assertSee($quiz->title);
    $this->patch(route('quizzes.restore', $quiz))->assertRedirectToRoute('quizzes.show', $quiz);

    $this->get(route('quizzes.show', $quiz))->assertOk()->assertSee($question->prompt);
    $this->assertModelExists($question);
});

test('the form saves four choices, one correct answer, and a custom time limit', function () {
    $quiz = QuizTemplate::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('quizzes.questions.create', $quiz))->assertOk()->assertSee('Pilihan D')->assertSee('value="20"', false);
    $this->post(route('quizzes.questions.store', $quiz), quizQuestionInput())
        ->assertRedirectToRoute('quizzes.show', $quiz);

    $question = $quiz->questions()->sole();
    expect($question->options)->toBe(['A' => 'PHP', 'B' => 'SQL', 'C' => 'CSS', 'D' => 'Python']);
    expect($question->correct_option)->toBe('C');
    expect($question->duration_seconds)->toBe(25);
    expect($question->position)->toBe(1);
    $this->get(route('quizzes.show', $quiz))->assertOk()->assertSee('25 detik')->assertSee('Benar');
});

test('the quiz detail renders Markdown in prompts and answer choices', function () {
    $quiz = QuizTemplate::factory()->create();
    QuizQuestion::factory()->create([
        'quiz_template_id' => $quiz->id,
        'prompt' => <<<'MARKDOWN'
            Apa **keluaran** dari kode berikut?

            ```php
            <?php
            if (true) {
                echo 42;
            }
            ```

            | Nilai | Tipe |
            | --- | --- |
            | 42 | bilangan bulat |
            MARKDOWN,
        'options' => ['A' => '`42`', 'B' => '**Kosong**', 'C' => 'Teks', 'D' => 'Galat'],
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('quizzes.show', $quiz))
        ->assertOk()
        ->assertSee('<strong>keluaran</strong>', false)
        ->assertSee('<pre><code class="language-php">&lt;?php', false)
        ->assertSee("\n    echo 42;\n", false)
        ->assertSee('<table>', false)
        ->assertSee('<code>42</code>', false)
        ->assertSee('<strong>Kosong</strong>', false);
});

test('quiz Markdown displays raw HTML as text and filters unsafe link destinations', function () {
    $quiz = QuizTemplate::factory()->create();
    $rawTag = '<strong data-quiz="raw">Contoh</strong>';
    QuizQuestion::factory()->create([
        'quiz_template_id' => $quiz->id,
        'prompt' => "Perhatikan {$rawTag}.",
        'options' => ['A' => '[tautan](javascript:alert%281%29)', 'B' => 'Pilihan B', 'C' => 'Pilihan C', 'D' => 'Pilihan D'],
    ]);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('quizzes.show', $quiz))
        ->assertOk()
        ->assertSee('&lt;strong data-quiz=', false)
        ->assertDontSee($rawTag, false)
        ->assertSee('tautan')
        ->assertDontSee('href="javascript:', false);
});

test('invalid question data is rejected with a field error', function (array $changed, string $field, string $message) {
    $quiz = QuizTemplate::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('quizzes.questions.create', $quiz))
        ->post(route('quizzes.questions.store', $quiz), [...quizQuestionInput(), ...$changed])
        ->assertRedirectToRoute('quizzes.questions.create', $quiz)
        ->assertSessionHasErrors([$field => $message]);

    $this->assertDatabaseEmpty('quiz_questions');
})->with([
    'fourth option is required' => [['option_d' => ''], 'option_d', 'Pilihan D wajib diisi.'],
    'different options are required' => [['option_d' => ' css '], 'option_d', 'Pilihan D harus berbeda dari pilihan C.'],
    'choice outside A to D' => [['correct_option' => 'E'], 'correct_option', 'Pilih satu jawaban benar dari A, B, C, atau D.'],
    'zero-second timer' => [['duration_seconds' => '0'], 'duration_seconds', 'Batas waktu harus antara 1 dan 300 detik.'],
    'overlong timer' => [['duration_seconds' => '301'], 'duration_seconds', 'Batas waktu harus antara 1 dan 300 detik.'],
]);

test('questions can be edited, moved across a deleted position, and appended', function () {
    $quiz = QuizTemplate::factory()->create();
    $first = QuizQuestion::factory()->create(['quiz_template_id' => $quiz->id, 'position' => 1, 'prompt' => 'Pertanyaan Pertama']);
    $middle = QuizQuestion::factory()->create(['quiz_template_id' => $quiz->id, 'position' => 2]);
    $last = QuizQuestion::factory()->create(['quiz_template_id' => $quiz->id, 'position' => 3]);
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('quizzes.questions.edit', [$quiz, $last]))->assertOk()->assertSee($last->prompt);
    $this->patch(route('quizzes.questions.update', [$quiz, $last]), [...quizQuestionInput(), 'prompt' => 'Pertanyaan Terakhir'])
        ->assertRedirectToRoute('quizzes.show', $quiz);
    $this->delete(route('quizzes.questions.destroy', [$quiz, $middle]))->assertRedirectToRoute('quizzes.show', $quiz);
    $this->patch(route('quizzes.questions.move', [$quiz, $last]), ['direction' => 'up'])
        ->assertRedirectToRoute('quizzes.show', $quiz);
    $this->post(route('quizzes.questions.store', $quiz), [...quizQuestionInput(), 'prompt' => 'Pertanyaan Tambahan'])
        ->assertRedirectToRoute('quizzes.show', $quiz);

    $this->assertModelMissing($middle);
    expect($first->fresh()->position)->toBe(3);
    expect($last->fresh()->position)->toBe(1);
    $this->get(route('quizzes.show', $quiz))->assertOk()
        ->assertSeeInOrder(['Pertanyaan Terakhir', 'Pertanyaan Pertama', 'Pertanyaan Tambahan']);
});

test('a question image is served privately and can be replaced and removed', function () {
    $disk = Storage::fake('local');
    $quiz = QuizTemplate::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('quizzes.questions.store', $quiz), [
        ...quizQuestionInput(),
        'image' => UploadedFile::fake()->image('diagram.png'),
        'image_alt' => 'Diagram awal',
    ])->assertRedirectToRoute('quizzes.show', $quiz);

    $question = $quiz->questions()->sole();
    $firstPath = $question->image_path;
    $disk->assertExists($firstPath);
    $image = route('quizzes.questions.image', [$quiz, $question]);
    $this->get($image)->assertOk()->assertStreamed()->assertHeader('Content-Type', 'image/png');
    $this->get(route('quizzes.show', $quiz))->assertOk()->assertSee('alt="Diagram awal"', false);

    $this->patch(route('quizzes.questions.update', [$quiz, $question]), [
        ...quizQuestionInput(),
        'image' => UploadedFile::fake()->image('diagram-baru.png'),
        'image_alt' => 'Diagram baru',
    ])->assertRedirectToRoute('quizzes.show', $quiz);

    $question->refresh();
    $secondPath = $question->image_path;
    expect($secondPath)->not->toBe($firstPath);
    $disk->assertExists($secondPath);
    $disk->assertMissing($firstPath);

    $this->patch(route('quizzes.questions.update', [$quiz, $question]), [...quizQuestionInput(), 'remove_image' => '1'])
        ->assertRedirectToRoute('quizzes.show', $quiz);

    $this->assertDatabaseHas('quiz_questions', ['id' => $question->id, 'image_path' => null, 'image_alt' => null]);
    $disk->assertMissing($secondPath);
    $this->get($image)->assertNotFound();
});

test('an image requires alternative text', function () {
    $disk = Storage::fake('local');
    $quiz = QuizTemplate::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('quizzes.questions.store', $quiz), [...quizQuestionInput(), 'image' => UploadedFile::fake()->image('diagram.png')])
        ->assertSessionHasErrors(['image_alt' => 'Deskripsi gambar wajib diisi.']);

    $this->assertDatabaseEmpty('quiz_questions');
    expect($disk->allFiles())->toBe([]);
});

test('the question editor rejects an unsupported image type', function () {
    $disk = Storage::fake('local');
    $quiz = QuizTemplate::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('quizzes.questions.store', $quiz), [
            ...quizQuestionInput(),
            'image' => UploadedFile::fake()->createWithContent('diagram.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            'image_alt' => 'Diagram',
        ])->assertSessionHasErrors('image');

    $this->assertDatabaseEmpty('quiz_questions');
    expect($disk->allFiles())->toBe([]);
});

test('question routes reject a question from a different template', function () {
    $quiz = QuizTemplate::factory()->create();
    $otherQuestion = QuizQuestion::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('quizzes.questions.edit', [$quiz, $otherQuestion]))->assertNotFound();
    $this->patch(route('quizzes.questions.move', [$quiz, $otherQuestion]), ['direction' => 'up'])->assertNotFound();
    $this->get(route('quizzes.questions.image', [$quiz, $otherQuestion]))->assertNotFound();

    $this->assertModelExists($otherQuestion);
});

test('guests and nonadmins cannot access quiz authoring or question images', function () {
    $quiz = QuizTemplate::factory()->create();
    $question = QuizQuestion::factory()->create(['quiz_template_id' => $quiz->id]);
    $image = route('quizzes.questions.image', [$quiz, $question]);

    $this->get($image)->assertRedirectToRoute('login');
    $this->actingAs(User::factory()->create())->get($image)->assertForbidden();
    $this->post(route('quizzes.store'), ['title' => 'Unauthorized'])->assertForbidden();

    $this->assertDatabaseMissing('quiz_templates', ['title' => 'Unauthorized']);
});

test('the demo seeder can be repeated without duplicating the sample quiz', function () {
    $admin = User::factory()->admin()->create();

    $this->seed(DemoQuizSeeder::class);
    $this->seed(DemoQuizSeeder::class);

    $quiz = QuizTemplate::sole();
    expect($quiz->created_by)->toBe($admin->id);
    expect($quiz->questions()->orderBy('position')->pluck('correct_option')->all())->toBe(['B', 'D']);
});
