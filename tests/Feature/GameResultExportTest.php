<?php

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\LiveGame;
use App\Models\LiveGameParticipant;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Testing\TestResponse;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

/** @param array<string, mixed> $attributes */
function completedGameForExport(User $host, CourseClass $courseClass, array $attributes = []): LiveGame
{
    return LiveGame::factory()->create([
        'host_id' => $host->id,
        'course_class_id' => $courseClass->id,
        'state' => 'finished',
        'active_slot' => null,
        'revealed_at_ms' => now()->getTimestampMs(),
        ...$attributes,
    ]);
}

/** @return array{cells: array<string, array{value: ?string, type: string}>, merges: list<string>, frozen: string} */
function readResultsWorkbook(TestResponse $response): array
{
    $response->assertDownload()->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    $path = $response->baseResponse->getFile()->getPathname();
    $archive = new ZipArchive;

    try {
        expect($archive->open($path, ZipArchive::RDONLY))->toBeTrue();
        $document = new DOMDocument;
        expect($document->loadXML($archive->getFromName('xl/worksheets/sheet1.xml')))->toBeTrue();
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        expect($xpath->query('//x:f')->length)->toBe(0);
        $cells = [];

        foreach ($xpath->query('//x:c') as $cell) {
            $cells[$cell->getAttribute('r')] = [
                'value' => $cell->firstElementChild?->textContent,
                'type' => $cell->getAttribute('t'),
            ];
        }

        $merges = [];

        foreach ($xpath->query('//x:mergeCell') as $merge) {
            $merges[] = $merge->getAttribute('ref');
        }

        return [
            'cells' => $cells,
            'merges' => $merges,
            'frozen' => $xpath->evaluate('string(//x:pane/@topLeftCell)'),
        ];
    } finally {
        $archive->close();
        unlink($path);
    }
}

test('the class export pairs recurring games chronologically and retains roster and numeric score semantics', function () {
    $host = User::factory()->admin()->create();
    $class = CourseClass::factory()->create([
        'class_code' => '2026/1/DEMO-100-L',
        'course_name' => 'Pemrograman Web & Basis Data',
        'section' => 'L',
        'lecturer_name' => 'Dosen Demo',
    ]);
    $current = Student::factory()->create(['nim' => '000101', 'name' => '=1+1']);
    $historical = Student::factory()->create(['nim' => '000102', 'name' => 'Mahasiswa Arsip']);
    $new = Student::factory()->create(['nim' => '000103', 'name' => 'Mahasiswa Baru']);
    Enrollment::factory()->create(['course_class_id' => $class->id, 'student_id' => $current->id]);
    Enrollment::factory()->create(['course_class_id' => $class->id, 'student_id' => $new->id]);
    $historical->delete();

    $later = completedGameForExport($host, $class, [
        'quiz_title' => 'Latihan PHP',
        'created_at' => '2026-12-03 16:00:00',
        'eligible_students' => [$current->only(['id', 'nim', 'name'])],
    ]);
    $earlier = completedGameForExport($host, $class, [
        'quiz_title' => 'Latihan PHP',
        'created_at' => '2026-12-02 16:00:00',
        'following_questions' => [[], []],
        'eligible_students' => [
            [...$current->only(['id', 'nim']), 'name' => 'Nama Lama'],
            $historical->only(['id', 'nim', 'name']),
        ],
    ]);
    LiveGameParticipant::factory()->create([
        'live_game_id' => $earlier->id, 'student_id' => $current->id, 'pure_score' => 2, 'speed_score' => 325,
    ]);
    LiveGameParticipant::factory()->create(['live_game_id' => $later->id, 'student_id' => $current->id]);
    completedGameForExport(User::factory()->admin()->create(), $class, ['quiz_title' => 'Kuis Host Lain']);
    completedGameForExport($host, CourseClass::factory()->create(), ['quiz_title' => 'Kuis Kelas Lain']);
    $this->actingAs($host);

    $this->get(route('classes.show', $class))->assertOk()->assertSee('Hasil kelas');
    $this->get(route('classes.results.show', $class))->assertOk()->assertSee('Unduh XLSX')->assertSee('Permainan terpilih (2)')
        ->assertDontSee('Kuis Host Lain')->assertDontSee('Kuis Kelas Lain');
    $response = $this->get(route('classes.results.export', $class))->assertDownload('hasil-kelas-2026-1-demo-100-l.xlsx');
    expect($response->headers->hasCacheControlDirective('no-store'))->toBeTrue();
    $sheet = readResultsWorkbook($response);
    $cells = $sheet['cells'];

    expect(array_column(array_intersect_key($cells, array_flip(['A1', 'B1', 'A2', 'B2', 'A3', 'B3', 'A4', 'B4'])), 'value'))->toBe([
        'Kelas ID', '2026/1/DEMO-100-L', 'Nama MK', 'Pemrograman Web & Basis Data', 'Kelas', 'L', 'Dosen Pengampu', 'Dosen Demo',
    ]);
    expect($cells['C6']['value'])->toBe("Latihan PHP\n03/12/2026 00:00 WITA · #".$earlier->id);
    expect($cells['E6']['value'])->toBe("Latihan PHP\n04/12/2026 00:00 WITA · #".$later->id);
    expect($sheet['merges'])->toContain('C6:D6', 'E6:F6');
    expect($sheet['frozen'])->toBe('C8');
    expect($cells['A7']['value'])->toBe('NIM');
    expect($cells['B7']['value'])->toBe('Nama');
    expect($cells['C7']['value'])->toBe('Skor Murni');
    expect($cells['D7']['value'])->toBe('Skor Kecepatan');
    expect($cells['A8'])->toBe(['value' => '000101', 'type' => 'inlineStr']);
    expect($cells['B8'])->toBe(['value' => '=1+1', 'type' => 'inlineStr']);
    expect($cells['C8'])->toBe(['value' => '66.7', 'type' => 'n']);
    expect($cells['D8'])->toBe(['value' => '325', 'type' => 'n']);
    expect($cells['E8'])->toBe(['value' => '0', 'type' => 'n']);
    expect($cells['F8'])->toBe(['value' => '0', 'type' => 'n']);
    expect($cells['A9']['value'])->toBe('000102');
    expect($cells['C9']['value'])->toBeNull();
    expect($cells['D9']['value'])->toBeNull();
    expect($cells['A10']['value'])->toBe('000103');
    expect($cells['E10']['value'])->toBeNull();
    expect($cells)->not->toHaveKey('G7');
});

test('single game downloads use only the saved cohort and remain available after a class is archived', function () {
    $host = User::factory()->admin()->create();
    $class = CourseClass::factory()->create(['class_code' => 'DEMO-EXPORT-L']);
    $student = Student::factory()->create(['nim' => '000501', 'name' => 'Nama Sekarang']);
    $absent = Student::factory()->create(['nim' => '000502', 'name' => 'Nama Absen']);
    $new = Student::factory()->create(['nim' => '000503']);
    Enrollment::factory()->create(['course_class_id' => $class->id, 'student_id' => $new->id]);
    $game = completedGameForExport($host, $class, [
        'eligible_students' => [
            [...$student->only(['id', 'nim']), 'name' => 'Nama Saat Kuis'],
            $absent->only(['id', 'nim', 'name']),
        ],
    ]);
    LiveGameParticipant::factory()->create([
        'live_game_id' => $game->id, 'student_id' => $student->id, 'pure_score' => 1, 'speed_score' => 190,
    ]);
    $class->delete();
    $this->actingAs($host);

    $this->get(route('live-games.host.results', $game))->assertOk()->assertSee('Unduh XLSX');
    $this->get(route('classes.results.show', $class))->assertOk();
    $response = $this->get(route('live-games.host.export', $game))->assertDownload('hasil-game-'.$game->id.'-demo-export-l.xlsx');
    $cells = readResultsWorkbook($response)['cells'];

    expect($cells['A8']['value'])->toBe('000501');
    expect($cells['B8']['value'])->toBe('Nama Saat Kuis');
    expect($cells['C8'])->toBe(['value' => '100', 'type' => 'n']);
    expect($cells['D8'])->toBe(['value' => '190', 'type' => 'n']);
    expect($cells['A9']['value'])->toBe('000502');
    expect($cells['C9']['value'])->toBeNull();
    expect($cells['D9']['value'])->toBeNull();
    expect($cells)->not->toHaveKey('E7')->not->toHaveKey('A10');
});

test('class date filters use the WITA day boundary and game selection restricts the exported columns', function () {
    $host = User::factory()->admin()->create();
    $class = CourseClass::factory()->create();
    $before = completedGameForExport($host, $class, ['quiz_title' => 'Hari sebelumnya', 'created_at' => '2026-12-02 15:59:59']);
    $onDate = completedGameForExport($host, $class, ['quiz_title' => 'Tepat tengah malam', 'created_at' => '2026-12-02 16:00:00']);
    completedGameForExport($host, $class, ['quiz_title' => 'Hari berikutnya', 'created_at' => '2026-12-03 16:00:00']);
    $this->actingAs($host);

    $filters = ['courseClass' => $class, 'from' => '2026-12-03', 'to' => '2026-12-03'];
    $this->get(route('classes.results.show', $filters))->assertOk()->assertSee('Permainan terpilih (1)')
        ->assertSee(route('classes.results.export', $filters));
    $day = readResultsWorkbook($this->get(route('classes.results.export', $filters)));
    $singleGame = readResultsWorkbook($this->get(route('classes.results.export', ['courseClass' => $class, 'game_id' => $before->id])));

    expect($day['cells']['C6']['value'])->toContain('#'.$onDate->id);
    expect($day['cells'])->not->toHaveKey('E6');
    expect($singleGame['cells']['C6']['value'])->toContain('#'.$before->id);
    expect($singleGame['cells'])->not->toHaveKey('E6');
});

test('invalid class export filter ranges redirect to the filter form', function () {
    $class = CourseClass::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('classes.results.export', ['courseClass' => $class, 'from' => '2026-12-03', 'to' => '2026-12-02']))
        ->assertRedirectToRoute('classes.results.show', $class)
        ->assertSessionHasErrors(['to' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.']);
});

test('downloads require authorized staff and active games stay out of exports', function () {
    $host = User::factory()->admin()->create();
    $class = CourseClass::factory()->create();
    $game = completedGameForExport($host, $class);
    $active = LiveGame::factory()->create(['host_id' => $host->id, 'course_class_id' => $class->id]);
    $classDownload = route('classes.results.export', $class);

    $this->get($classDownload)->assertRedirectToRoute('login');
    $this->actingAs(User::factory()->create())->get($classDownload)->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('live-games.host.export', $game))->assertForbidden();
    $this->get(route('classes.results.export', ['courseClass' => $class, 'game_id' => $game->id]))
        ->assertSessionHasErrors('game_id');
    $this->actingAs($host)->get(route('live-games.host.export', $active))->assertNotFound();
    $otherClass = CourseClass::factory()->create();
    $this->get(route('classes.results.export', ['courseClass' => $otherClass, 'game_id' => $game->id]))
        ->assertSessionHasErrors('game_id');
});
