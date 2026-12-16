<?php

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\LiveGame;
use App\Models\LiveGameAnswer;
use App\Models\LiveGameParticipant;
use App\Models\QuizQuestion;
use App\Models\QuizTemplate;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('an admin opens a lobby with a roster and ordered question snapshots', function () {
    $host = User::factory()->admin()->create();
    $class = CourseClass::factory()->create();
    $student = Student::factory()->create(['nim' => '001234']);
    $quiz = QuizTemplate::factory()->create();
    $question = QuizQuestion::factory()->create([
        'quiz_template_id' => $quiz->id,
        'prompt' => "Perhatikan kode ini.\n\n**PHP**",
    ]);
    $later = QuizQuestion::factory()->create([
        'quiz_template_id' => $quiz->id, 'position' => 4, 'prompt' => 'Pertanyaan berikutnya dari snapshot.',
    ]);
    Enrollment::factory()->create(['course_class_id' => $class->id, 'student_id' => $student->id]);
    $this->actingAs($host);

    $this->get(route('live-games.host.create', ['quiz' => $quiz->id]))->assertOk()->assertSee($quiz->title);
    $response = $this->post(route('live-games.host.store'), [
        'course_class_id' => $class->id, 'quiz_template_id' => $quiz->id,
    ]);

    $game = LiveGame::sole();
    $response->assertRedirectToRoute('live-games.host.show', $game);
    expect($game->host_id)->toBe($host->id);
    expect($game->eligible_students)->toBe([['id' => $student->id, 'nim' => $student->nim, 'name' => $student->name]]);
    expect($game->question['prompt'])->toBe($question->prompt);
    $later->update(['prompt' => 'Versi baru template']);
    expect($game->fresh()->questionAt(2)['prompt'])->toBe('Pertanyaan berikutnya dari snapshot.');
    $this->get(route('live-games.host.show', $game))->assertOk()->assertSee('Buka proyektor');
    $this->get(route('live-games.projector.show', $game->projector_code))->assertOk()
        ->assertSee('data:image/svg+xml;base64,', false)
        ->assertSee(route('live-games.join', $game->join_code))
        ->assertSee('<strong>PHP</strong>', false)
        ->assertDontSee('Pertanyaan berikutnya dari snapshot.')
        ->assertDontSee('correct_option')
        ->assertDontSee($student->nim)
        ->assertDontSee('Keluar');
});

test('room settings override only the snapshots and show the current question once play begins', function () {
    $this->freezeTime();
    Storage::fake('local');
    Storage::disk('local')->put('diagram.png', 'image');
    $class = CourseClass::factory()->create();
    $student = Student::factory()->create(['nim' => '001234']);
    Enrollment::factory()->create(['course_class_id' => $class->id, 'student_id' => $student->id]);
    $quiz = QuizTemplate::factory()->create();
    $first = QuizQuestion::factory()->create([
        'quiz_template_id' => $quiz->id, 'position' => 1, 'prompt' => 'Kode **pertama**', 'duration_seconds' => 10, 'image_path' => 'diagram.png',
    ]);
    QuizQuestion::factory()->create(['quiz_template_id' => $quiz->id, 'position' => 2, 'prompt' => 'Soal rahasia']);
    $room = ['course_class_id' => $class->id, 'quiz_template_id' => $quiz->id];
    $this->actingAs(User::factory()->admin()->create());
    $this->post(route('live-games.host.store'), $room + ['duration_seconds' => 301, 'show_questions' => 'yes'])
        ->assertSessionHasErrors(['duration_seconds', 'show_questions']);
    $this->post(route('live-games.host.store'), $room + ['duration_seconds' => 45, 'show_questions' => '1'])->assertRedirect();
    $game = LiveGame::sole();
    expect($first->refresh()->duration_seconds)->toBe(10);
    expect($game->questionAt(2)['duration_seconds'])->toBe(45);
    $player = route('live-games.player.state', $game->join_code);
    $image = route('live-games.player.image', [$game->join_code, 'question' => 1]);
    $this->post(route('live-games.join.store', $game->join_code), ['nim' => $student->nim])->assertRedirect();
    $this->getJson($player)->assertOk()->assertJsonMissingPath('question_html');
    $this->post(route('live-games.host.update', $game), ['action' => 'start', 'question_number' => 1])->assertRedirect();
    $game->refresh();
    expect($game->ends_at_ms - $game->starts_at_ms)->toBe(45000);
    $this->getJson($player)->assertOk()->assertJsonMissingPath('question_html');
    $this->get($image)->assertNotFound();
    $this->travel(6)->seconds();
    $payload = $this->getJson($player)->assertOk()->assertJsonMissingPath('correct_option');
    expect($payload->json('question_html'))->toContain('<strong>pertama</strong>', $image, 'form="answer-form"', 'data-answer-choice="B"')->not->toContain('Soal rahasia', $game->projector_code);
    $this->get($image)->assertOk()->assertStreamed();
    $this->get(route('live-games.player.show', $game->join_code))->assertOk()->assertSee('<strong>pertama</strong>', false)
        ->assertSee('aria-labelledby="letter-B choice-B"', false)
        ->assertDontSee('Pilih jawaban B');
    $this->getJson($player.'?known_question=1')->assertJsonMissingPath('question_html');
});

test('the host advances after each reveal and both scores accumulate across questions', function () {
    $anchor = Carbon::parse('2026-12-02 10:00:00')->toImmutable();
    $this->travelTo($anchor);
    $host = User::factory()->admin()->create();
    $game = LiveGame::factory()->create([
        'host_id' => $host->id,
        'following_questions' => [[
            'prompt' => 'Soal kedua tentang **PHP**.',
            'options' => ['A' => '20', 'B' => '40', 'C' => '60', 'D' => '80'],
            'correct_option' => 'B',
            'duration_seconds' => 10,
            'image_path' => null,
            'image_alt' => null,
        ]],
    ]);
    $secret = 'multiround-student';
    $participant = LiveGameParticipant::factory()->create([
        'live_game_id' => $game->id, 'nim' => '007654', 'session_token' => hash('sha256', $secret),
    ]);
    $unanswered = LiveGameParticipant::factory()->create(['live_game_id' => $game->id]);
    $this->actingAs($host)->withSession(['live_player' => ['game_id' => $game->id, 'id' => $participant->id, 'token' => $secret]]);
    $control = route('live-games.host.update', $game);
    $hostState = route('live-games.host.state', $game);
    $player = route('live-games.player.state', $game->join_code);
    $answer = route('live-games.player.answer', $game->join_code);
    $projector = route('live-games.projector.state', [$game->projector_code, 'known_question' => 1]);
    $results = route('live-games.host.results', $game);

    $this->post($control, ['action' => 'start', 'question_number' => 1])->assertRedirect();
    $this->travelTo($anchor->addSeconds(10));
    $this->post($control, ['action' => 'next', 'question_number' => 1])->assertSessionHasErrors('room');
    $this->postJson($answer, ['choice' => 'A', 'question_number' => 1])->assertOk();
    $this->post($control, ['action' => 'close', 'question_number' => 1])->assertRedirect();
    $this->post($control, ['action' => 'reveal', 'question_number' => 1])->assertRedirect();
    $this->getJson($projector)->assertOk()->assertJsonPath('correct_option', 'A')->assertJsonPath('leaderboard.0.speed_score', 175)
        ->assertJsonMissingPath('question_html');
    $this->get($results)->assertNotFound();

    $this->get(route('live-games.projector.show', $game->projector_code))->assertOk()
        ->assertSee('Tutup jawaban')->assertSee('Tampilkan hasil')->assertSee('Pertanyaan berikutnya');
    $this->postJson($control, ['action' => 'next', 'question_number' => 1])->assertNoContent();
    $this->getJson($hostState)->assertOk()->assertJsonPath('answered', 0)->assertJsonPath('question_number', 2);
    $this->getJson($player)->assertOk()->assertJsonPath('question_number', 2)->assertJsonPath('answer', null)
        ->assertJsonMissingPath('speed_score')->assertJsonMissingPath('question_html');
    $secondScreen = $this->getJson($projector)->assertOk()->assertJsonPath('phase', 'countdown')
        ->assertJsonPath('question_count', 2)->assertJsonMissingPath('correct_option')->assertJsonMissingPath('leaderboard');
    expect($secondScreen->json('question_html'))->toContain('Soal kedua tentang <strong>PHP</strong>');
    $this->postJson($answer, ['choice' => 'D', 'question_number' => 1])->assertOk()->assertExactJson(['answer' => 'A']);
    $this->postJson($answer, ['choice' => 'B'])->assertUnprocessable()->assertJsonValidationErrors('question_number');

    $this->travelTo($anchor->addSeconds(20));
    $this->postJson($answer, ['choice' => 'B', 'question_number' => 2])->assertOk()->assertExactJson(['answer' => 'B']);
    $this->travelTo($anchor->addSeconds(25));
    $this->post($control, ['action' => 'reveal', 'question_number' => 2])->assertRedirect();
    $this->post($control, ['action' => 'next', 'question_number' => 1])->assertSessionHasErrors('room');
    $this->getJson($player)->assertOk()->assertJsonPath('correct_option', 'B')->assertJsonPath('speed_score', 325)->assertJsonMissingPath('pure_score');
    $this->post($control, ['action' => 'finish', 'question_number' => 2])->assertRedirect();

    $this->assertDatabaseCount('live_game_answers', 2);
    $this->assertDatabaseHas('live_game_answers', [
        'question_number' => 2, 'selected_option' => 'B', 'pure_score' => 1, 'speed_score' => 150,
    ]);
    $this->assertDatabaseHas('live_game_participants', ['id' => $participant->id, 'pure_score' => 2, 'speed_score' => 325]);
    $this->assertDatabaseHas('live_game_participants', ['id' => $unanswered->id, 'pure_score' => 0, 'speed_score' => 0]);
    $this->get(route('live-games.host.history'))->assertOk()->assertSee($game->quiz_title)->assertSee('Lihat hasil');
    $this->get($results)->assertOk()->assertSeeInOrder(['Skor Murni', '007654', '100% (2/2)', '325']);
    $this->actingAs(User::factory()->admin()->create())->get($results)->assertForbidden();
});

test('an unanswered earlier question cannot accept a late submission during the next one', function () {
    $now = now()->getTimestampMs();
    $game = LiveGame::factory()->create([
        'state' => 'scheduled',
        'question_number' => 2,
        'starts_at_ms' => $now - 1000,
        'ends_at_ms' => $now + 19000,
        'following_questions' => [[
            'prompt' => 'Soal kedua.', 'options' => ['A' => '1', 'B' => '2', 'C' => '3', 'D' => '4'],
            'duration_seconds' => 20, 'correct_option' => 'B', 'image_path' => null, 'image_alt' => null,
        ]],
    ]);
    $secret = 'stale-tab';
    $participant = LiveGameParticipant::factory()->create(['live_game_id' => $game->id, 'session_token' => hash('sha256', $secret)]);

    $this->withSession(['live_player' => ['game_id' => $game->id, 'id' => $participant->id, 'token' => $secret]])
        ->postJson(route('live-games.player.answer', $game->join_code), ['choice' => 'A', 'question_number' => 1])
        ->assertUnprocessable()->assertJsonValidationErrors('choice');

    $this->assertDatabaseEmpty('live_game_answers');
});

test('the projector retains a copied image after the template question changes', function () {
    $disk = Storage::fake('local');
    $disk->put('quiz-questions/example.png', 'original image');
    $host = User::factory()->admin()->create();
    $class = CourseClass::factory()->create();
    Enrollment::factory()->create(['course_class_id' => $class->id]);
    $quiz = QuizTemplate::factory()->create();
    $question = QuizQuestion::factory()->create([
        'quiz_template_id' => $quiz->id, 'image_path' => 'quiz-questions/example.png', 'image_alt' => 'Diagram PHP',
    ]);
    $this->actingAs($host);

    $this->post(route('live-games.host.store'), ['course_class_id' => $class->id, 'quiz_template_id' => $quiz->id])->assertRedirect();
    $game = LiveGame::sole();
    $question->update(['image_path' => null]);
    $disk->delete('quiz-questions/example.png');

    expect($disk->get($game->question['image_path']))->toBe('original image');
    $this->get(route('live-games.projector.image', $game->projector_code))->assertOk()->assertStreamed();
});

test('only the room host can control the game', function () {
    $game = LiveGame::factory()->create();

    $this->get(route('live-games.projector.show', $game->projector_code))->assertOk()->assertDontSee('data-host-action');
    $this->post(route('live-games.host.update', $game), ['action' => 'finish'])->assertRedirectToRoute('login');
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('live-games.host.update', $game), ['action' => 'finish'])->assertForbidden();
    $this->getJson(route('live-games.host.state', $game))->assertForbidden();
    $this->get(route('live-games.projector.show', $game->projector_code))->assertOk()->assertDontSee('data-host-action');

    expect($game->fresh()->state)->toBe('lobby');
});

test('only one room can be active and finishing releases the slot', function () {
    $host = User::factory()->admin()->create();
    $game = LiveGame::factory()->create(['host_id' => $host->id]);
    Enrollment::factory()->create(['course_class_id' => $game->course_class_id]);
    QuizQuestion::factory()->create(['quiz_template_id' => $game->quiz_template_id]);
    $this->actingAs($host);
    $settings = ['course_class_id' => $game->course_class_id, 'quiz_template_id' => $game->quiz_template_id];

    $this->post(route('live-games.host.store'), $settings)->assertSessionHasErrors('room');
    $this->assertDatabaseCount('live_games', 1);

    $this->post(route('live-games.host.update', $game), ['action' => 'finish'])->assertRedirectToRoute('live-games.host.show', $game);
    $this->post(route('live-games.host.store'), $settings)->assertRedirect();

    $this->assertDatabaseCount('live_games', 2);
    $this->assertDatabaseHas('live_games', ['id' => $game->id, 'active_slot' => null, 'state' => 'finished']);
});

test('a roster NIM joins with leading zeros and can refresh without a duplicate seat', function () {
    $student = Student::factory()->create(['nim' => '001234']);
    $game = LiveGame::factory()->create(['eligible_students' => [$student->only(['id', 'nim', 'name'])]]);
    $join = route('live-games.join', $game->join_code);
    $play = route('live-games.player.show', $game->join_code);

    $this->get($join)->assertOk()->assertSee('Gabung permainan');
    $this->post($join, ['nim' => '1234'])->assertSessionHasErrors('nim');
    $joined = $this->post($join, ['nim' => $student->nim]);
    $joined->assertRedirect($play);
    $cookie = config('session.cookie');
    $this->withCookie($cookie, $joined->getCookie($cookie)->getValue());

    $this->get($join)->assertRedirect($play);
    $this->get($play)->assertOk()->assertSee('Pilih jawaban A')->assertDontSee($student->nim);
    $this->assertDatabaseHas('live_game_participants', ['live_game_id' => $game->id, 'student_id' => $student->id]);
    $this->assertDatabaseCount('live_game_participants', 1);
});

test('the lobby rejects the thirty-sixth seat', function () {
    $student = Student::factory()->create(['nim' => '005555']);
    $game = LiveGame::factory()->create(['eligible_students' => [$student->only(['id', 'nim', 'name'])]]);
    LiveGameParticipant::factory()->count(35)->create(['live_game_id' => $game->id]);

    $this->post(route('live-games.join.store', $game->join_code), ['nim' => $student->nim])
        ->assertSessionHasErrors(['nim' => 'Ruang sudah penuh.']);

    $this->assertDatabaseCount('live_game_participants', 35);
});

test('the host schedules, closes and reveals one question and answer retries stay idempotent', function () {
    $anchor = Carbon::parse('2026-12-02 10:00:00')->toImmutable();
    $this->travelTo($anchor);
    $host = User::factory()->admin()->create();
    $game = LiveGame::factory()->create(['host_id' => $host->id]);
    $secret = 'first-answer-token';
    $participant = LiveGameParticipant::factory()->create([
        'student_name' => 'Rani Putri Lestari',
        'live_game_id' => $game->id, 'session_token' => hash('sha256', $secret),
    ]);
    $this->actingAs($host)->withSession(['live_player' => ['game_id' => $game->id, 'id' => $participant->id, 'token' => $secret]]);

    $control = route('live-games.host.update', $game);
    $state = route('live-games.player.state', $game->join_code);
    $answer = route('live-games.player.answer', $game->join_code);
    $screen = route('live-games.projector.state', $game->projector_code);

    $this->getJson($screen)->assertOk()->assertJsonPath('phase', 'lobby')->assertJsonPath('joined', 1);
    $this->post($control, ['action' => 'start'])->assertRedirectToRoute('live-games.host.show', $game);
    $this->getJson($state)->assertOk()->assertJsonPath('phase', 'countdown')
        ->assertJsonPath('starts_at', $anchor->addSeconds(5)->getTimestampMs())
        ->assertJsonPath('ends_at', $anchor->addSeconds(25)->getTimestampMs())
        ->assertJsonMissingPath('correct_option');
    $this->postJson($answer, ['choice' => 'A'])->assertUnprocessable()->assertJsonValidationErrors('choice');

    $this->travelTo($anchor->addSeconds(10));
    $this->getJson($screen)->assertOk()->assertJsonPath('phase', 'question')->assertJsonMissingPath('correct_option');
    $this->postJson($answer, ['choice' => 'A'])->assertOk()->assertExactJson(['answer' => 'A']);
    $this->postJson($answer, ['choice' => 'B'])->assertOk()->assertExactJson(['answer' => 'A']);
    $this->getJson($state)->assertOk()->assertJsonPath('answer', 'A')->assertJsonMissingPath('speed_score');

    $this->post($control, ['action' => 'close'])->assertRedirectToRoute('live-games.host.show', $game);
    $this->getJson($screen)->assertOk()->assertJsonPath('phase', 'closed')->assertJsonMissingPath('correct_option');
    $this->post($control, ['action' => 'reveal'])->assertRedirectToRoute('live-games.host.show', $game);
    $this->getJson($screen)->assertOk()->assertJsonPath('correct_option', 'A')
        ->assertJsonPath('leaderboard.0.speed_score', 175)
        ->assertJsonPath('leaderboard.0.name', 'Rani Putri Lestari')
        ->assertJsonMissingPath('leaderboard.0.pure_score')->assertJsonMissingPath('leaderboard.0.nim');
    $this->getJson($state)->assertOk()->assertJsonPath('speed_score', 175)->assertJsonMissingPath('pure_score');
    $this->post($control, ['action' => 'finish'])->assertRedirectToRoute('live-games.host.show', $game);
    $this->getJson($screen)->assertOk()->assertJsonPath('phase', 'finished')->assertJsonPath('correct_option', 'A');

    $this->assertDatabaseCount('live_game_answers', 1);
    $this->assertDatabaseHas('live_game_answers', [
        'selected_option' => 'A', 'response_time_ms' => 5000, 'pure_score' => 1, 'speed_score' => 175,
    ]);
    $this->assertDatabaseHas('live_game_participants', ['id' => $participant->id, 'pure_score' => 1, 'speed_score' => 175]);
});

test('the deadline closes submissions at the exact server timestamp', function () {
    $deadline = now()->getTimestampMs();
    $game = LiveGame::factory()->create(['state' => 'scheduled', 'starts_at_ms' => $deadline - 20000, 'ends_at_ms' => $deadline]);
    $secret = 'late-device';
    $participant = LiveGameParticipant::factory()->create(['live_game_id' => $game->id, 'session_token' => hash('sha256', $secret)]);
    $this->withSession(['live_player' => ['game_id' => $game->id, 'id' => $participant->id, 'token' => $secret]]);

    $this->travelTo(Carbon::createFromTimestampMs($deadline));
    $this->postJson(route('live-games.player.answer', $game->join_code), ['choice' => 'A'])
        ->assertUnprocessable()->assertJsonValidationErrors('choice');
    $this->getJson(route('live-games.projector.state', $game->projector_code))->assertOk()->assertJsonPath('phase', 'closed');

    $this->assertDatabaseEmpty('live_game_answers');
});

test('a wrong answer records zero for both scores', function () {
    $now = now()->getTimestampMs();
    $game = LiveGame::factory()->create(['state' => 'scheduled', 'starts_at_ms' => $now - 500, 'ends_at_ms' => $now + 19500]);
    $secret = 'wrong-answer-device';
    $participant = LiveGameParticipant::factory()->create(['live_game_id' => $game->id, 'session_token' => hash('sha256', $secret)]);

    $this->withSession(['live_player' => ['game_id' => $game->id, 'id' => $participant->id, 'token' => $secret]])
        ->postJson(route('live-games.player.answer', $game->join_code), ['choice' => 'B'])
        ->assertOk()->assertExactJson(['answer' => 'B']);

    $this->assertDatabaseHas('live_game_answers', ['live_game_participant_id' => $participant->id, 'pure_score' => 0, 'speed_score' => 0]);
});

test('the host can recover a student on another device after play begins', function () {
    $host = User::factory()->admin()->create();
    $student = Student::factory()->create(['nim' => '000900']);
    $newStudent = Student::factory()->create(['nim' => '000901']);
    $game = LiveGame::factory()->create([
        'host_id' => $host->id, 'state' => 'closed',
        'eligible_students' => [$student->only(['id', 'nim', 'name']), $newStudent->only(['id', 'nim', 'name'])],
    ]);
    $oldSecret = 'old-device';
    $participant = LiveGameParticipant::factory()->create([
        'live_game_id' => $game->id, 'student_id' => $student->id, 'nim' => $student->nim,
        'session_token' => hash('sha256', $oldSecret),
    ]);
    LiveGameAnswer::factory()->create(['live_game_participant_id' => $participant->id]);
    $join = route('live-games.join', $game->join_code);
    $state = route('live-games.player.state', $game->join_code);

    $this->post($join, ['nim' => $newStudent->nim])->assertSessionHasErrors('nim');
    $this->post($join, ['nim' => $student->nim])->assertSessionHasErrors('nim');
    $this->actingAs($host)->post(route('live-games.host.participant', [$game, $participant->id]), ['action' => 'release'])
        ->assertRedirectToRoute('live-games.host.show', $game);
    $this->withSession(['live_player' => ['game_id' => $game->id, 'id' => $participant->id, 'token' => $oldSecret]])
        ->getJson($state)->assertNotFound();

    $this->post($join, ['nim' => $student->nim])->assertRedirectToRoute('live-games.player.show', $game->join_code);
    $this->getJson($state)->assertOk()->assertJsonPath('answer', 'A');
    $this->assertDatabaseCount('live_game_participants', 1);
    $this->assertDatabaseCount('live_game_answers', 1);
});
