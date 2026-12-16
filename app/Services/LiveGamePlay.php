<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\LiveGame;
use App\Models\LiveGameAnswer;
use App\Models\LiveGameParticipant;
use App\Models\QuizTemplate;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class LiveGamePlay
{
    public function create(User $host, int $classId, int $quizId, ?int $durationSeconds = null, bool $showQuestions = false): LiveGame
    {
        $joinCode = (string) Str::ulid();
        $snapshotImages = [];

        try {
            return DB::transaction(function () use ($host, $classId, $quizId, $durationSeconds, $showQuestions, $joinCode, &$snapshotImages): LiveGame {
                $courseClass = CourseClass::query()->findOrFail($classId);
                $quiz = QuizTemplate::query()->lockForUpdate()->findOrFail($quizId);
                $questions = $quiz->questions()->orderBy('position')->get();

                if ($questions->isEmpty()) {
                    throw ValidationException::withMessages(['quiz_template_id' => 'Tambahkan pertanyaan sebelum membuka ruang.']);
                }

                $roster = $courseClass->students()->get(['students.id', 'students.nim', 'students.name'])
                    ->map(fn ($student): array => $student->only(['id', 'nim', 'name']))->all();

                if ($roster === []) {
                    throw ValidationException::withMessages(['course_class_id' => 'Kelas belum memiliki mahasiswa aktif.']);
                }

                $snapshots = [];

                foreach ($questions as $index => $question) {
                    $snapshotImage = null;

                    if ($question->image_path !== null) {
                        $snapshotImage = 'live-games/'.$joinCode.'-'.($index + 1).'.'.pathinfo($question->image_path, PATHINFO_EXTENSION);
                        $snapshotImages[] = $snapshotImage;

                        if (! Storage::disk('local')->copy($question->image_path, $snapshotImage)) {
                            throw ValidationException::withMessages(['quiz_template_id' => 'Gambar pertanyaan gagal disalin. Periksa gambar di template.']);
                        }
                    }

                    $snapshots[] = [...$question->only(['prompt', 'options', 'correct_option', 'image_alt']),
                        'duration_seconds' => $durationSeconds ?? $question->duration_seconds,
                        'show_questions' => $showQuestions,
                        'image_path' => $snapshotImage,
                    ];
                }

                $firstQuestion = array_shift($snapshots);

                return LiveGame::create([
                    'course_class_id' => $courseClass->id,
                    'quiz_template_id' => $quiz->id,
                    'host_id' => $host->id,
                    'join_code' => $joinCode,
                    'projector_code' => Str::random(32),
                    'active_slot' => 1,
                    'class_label' => $courseClass->course_name.' · Kelas '.$courseClass->section,
                    'quiz_title' => $quiz->title,
                    'state' => 'lobby',
                    'question' => $firstQuestion,
                    'question_number' => 1,
                    'following_questions' => $snapshots ?: null,
                    'eligible_students' => $roster,
                ]);
            });
        } catch (Throwable $exception) {
            if ($snapshotImages !== []) {
                Storage::disk('local')->delete($snapshotImages);
            }

            if ($exception instanceof UniqueConstraintViolationException) {
                throw ValidationException::withMessages(['room' => 'Selesaikan ruang yang masih aktif sebelum membuka ruang baru.']);
            }

            throw $exception;
        }
    }

    public function transition(LiveGame $game, string $action, int $questionNumber): void
    {
        DB::transaction(function () use ($game, $action, $questionNumber): void {
            $game = $this->lock($game);
            $now = now()->getTimestampMs();
            $phase = $game->phase($now);
            $hasNext = $game->question_number < $game->questionCount();

            if ($questionNumber !== $game->question_number) {
                throw ValidationException::withMessages(['room' => 'Pertanyaan sudah berganti. Muat ulang halaman host.']);
            }

            $changes = match (true) {
                $action === 'start' && $phase === 'lobby' && $game->participants()->exists() => $this->schedule($game, $now, $questionNumber),
                $action === 'next' && $phase === 'revealed' && $hasNext => $this->schedule($game, $now, $questionNumber + 1),
                $action === 'close' && $phase === 'question' => ['state' => 'closed', 'closed_at_ms' => $now],
                $action === 'reveal' && $phase === 'closed' => [
                    'state' => 'revealed',
                    'closed_at_ms' => $game->closed_at_ms ?? $game->ends_at_ms,
                    'revealed_at_ms' => $now,
                ],
                $action === 'finish' && ($phase === 'lobby' || ($phase === 'revealed' && ! $hasNext)) => ['state' => 'finished', 'active_slot' => null],
                default => throw ValidationException::withMessages(['room' => 'Tindakan ini tidak tersedia pada tahap permainan sekarang.']),
            };

            $game->update($changes);
        }, attempts: 3);
    }

    /** @return array{id: int, token: string} */
    public function join(LiveGame $game, string $nim): array
    {
        return DB::transaction(function () use ($game, $nim): array {
            $game = $this->lock($game);
            $student = collect($game->eligible_students)->first(fn (array $student): bool => $student['nim'] === $nim);

            if ($student === null || $game->state === 'finished') {
                throw ValidationException::withMessages(['nim' => 'NIM ini tidak dapat bergabung di ruang ini.']);
            }

            $secret = Str::random(48);
            $token = hash('sha256', $secret);
            $participant = $game->participants()->where('student_id', $student['id'])->first();

            if ($participant !== null) {
                if ($participant->session_token !== null) {
                    throw ValidationException::withMessages(['nim' => 'NIM sudah bergabung. Hubungi host jika perlu pindah perangkat.']);
                }

                $participant->update(['session_token' => $token]);

                return ['id' => $participant->id, 'token' => $secret];
            }

            if ($game->state !== 'lobby') {
                throw ValidationException::withMessages(['nim' => 'Pendaftaran ditutup karena permainan sudah dimulai.']);
            }

            if ($game->participants()->count() >= LiveGame::PLAYER_LIMIT) {
                throw ValidationException::withMessages(['nim' => 'Ruang sudah penuh.']);
            }

            $participant = $game->participants()->create([
                'student_id' => $student['id'],
                'student_name' => $student['name'],
                'nim' => $student['nim'],
                'session_token' => $token,
            ]);

            return ['id' => $participant->id, 'token' => $secret];
        }, attempts: 3);
    }

    public function removeOrRelease(LiveGame $game, int $participantId, bool $remove): void
    {
        DB::transaction(function () use ($game, $participantId, $remove): void {
            $game = $this->lock($game);
            $participant = $game->participants()->findOrFail($participantId);

            if ($game->state === 'finished' || ($remove && $game->state !== 'lobby')) {
                throw ValidationException::withMessages(['room' => 'Tindakan ini tidak tersedia pada tahap permainan sekarang.']);
            }

            if ($remove) {
                $participant->delete();
            } else {
                $participant->update(['session_token' => null]);
            }
        }, attempts: 3);
    }

    public function answer(LiveGame $game, LiveGameParticipant $participant, string $choice, int $questionNumber, int $receivedAt): LiveGameAnswer
    {
        return DB::transaction(function () use ($game, $participant, $choice, $questionNumber, $receivedAt): LiveGameAnswer {
            $game = $this->lock($game);
            $participant = $game->participants()->where('session_token', $participant->session_token)->findOrFail($participant->id);
            $answer = $participant->answers()->where('question_number', $questionNumber)->first();

            if ($answer !== null) {
                return $answer;
            }

            if ($questionNumber !== $game->question_number || $game->phase($receivedAt) !== 'question') {
                throw ValidationException::withMessages(['choice' => 'Pertanyaan sedang tidak menerima jawaban.']);
            }

            $elapsed = $receivedAt - $game->starts_at_ms;
            $duration = $game->ends_at_ms - $game->starts_at_ms;
            $correct = $choice === $game->questionAt($questionNumber)['correct_option'];
            $scores = [
                'pure_score' => (int) $correct,
                'speed_score' => $correct ? 100 + (int) round(100 * ($duration - $elapsed) / $duration) : 0,
            ];

            $answer = $participant->answers()->create([
                'question_number' => $questionNumber,
                'selected_option' => $choice,
                'response_time_ms' => $elapsed,
                ...$scores,
            ]);

            $participant->update([
                'pure_score' => $participant->pure_score + $scores['pure_score'],
                'speed_score' => $participant->speed_score + $scores['speed_score'],
            ]);

            return $answer;
        }, attempts: 3);
    }

    /** @return array{state: string, question_number: int, starts_at_ms: int, ends_at_ms: int, closed_at_ms: null, revealed_at_ms: null} */
    private function schedule(LiveGame $game, int $now, int $questionNumber): array
    {
        $start = $now + LiveGame::START_COUNTDOWN_MS;

        return [
            'state' => 'scheduled',
            'question_number' => $questionNumber,
            'starts_at_ms' => $start,
            'ends_at_ms' => $start + $game->questionAt($questionNumber)['duration_seconds'] * 1000,
            'closed_at_ms' => null,
            'revealed_at_ms' => null,
        ];
    }

    private function lock(LiveGame $game): LiveGame
    {
        return LiveGame::query()->lockForUpdate()->findOrFail($game->id);
    }
}
