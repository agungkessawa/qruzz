<?php

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Testing\TestResponse;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

/**
 * Build a small, fictional workbook with the same header and roster layout as Template Nilai.
 *
 * @param  list<string>  $rosterRows
 */
function rosterWorkbook(array $rosterRows, string $classCode = '2026/1/DEMO-100-L'): UploadedFile
{
    $workbook = <<<'XML'
        <workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
            <sheets><sheet name="Worksheet" sheetId="1" r:id="rId1"/></sheets>
        </workbook>
        XML;

    $relationships = <<<'XML'
        <Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
            <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>
        </Relationships>
        XML;

    $sharedStrings = <<<'XML'
        <sst xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
            <si><t>NIM</t></si><si><t>Nama</t></si><si><r><t xml:space="preserve">Mahasiswa </t></r><r><t>Demo</t></r></si>
        </sst>
        XML;

    $styles = <<<'XML'
        <styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
            <numFmts count="1"><numFmt numFmtId="164" formatCode="000000"/></numFmts>
            <cellXfs count="2"><xf numFmtId="0"/><xf numFmtId="164"/></cellXfs>
        </styleSheet>
        XML;

    $sheet = <<<XML
        <worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>
            <row r="1"><c r="A1" t="inlineStr"><is><t>Kelas ID</t></is></c><c r="C1" t="inlineStr"><is><t>: {$classCode}</t></is></c></row>
            <row r="2"><c r="A2" t="inlineStr"><is><t>Nama MK</t></is></c><c r="C2" t="inlineStr"><is><t>: Mata Kuliah Demo</t></is></c></row>
            <row r="3"><c r="A3" t="inlineStr"><is><t>Kelas</t></is></c><c r="C3" t="inlineStr"><is><t>: L</t></is></c></row>
            <row r="4"><c r="A4" t="inlineStr"><is><t>Dosen Pengampu</t></is></c><c r="C4" t="inlineStr"><is><t>: Dosen Demo</t></is></c></row>
            <row r="6"><c r="A6" t="inlineStr"><is><t>Bobot Penilaian</t></is></c></row>
            <row r="7"><c r="B7" t="s"><v>0</v></c><c r="C7" t="s"><v>1</v></c></row>
        XML;

    $path = tempnam(sys_get_temp_dir(), 'qruzz-xlsx-');

    try {
        $archive = new ZipArchive;
        $archive->open($path, ZipArchive::OVERWRITE);
        $archive->addFromString('xl/workbook.xml', $workbook);
        $archive->addFromString('xl/_rels/workbook.xml.rels', $relationships);
        $archive->addFromString('xl/sharedStrings.xml', $sharedStrings);
        $archive->addFromString('xl/styles.xml', $styles);
        $archive->addFromString('xl/worksheets/sheet1.xml', $sheet.implode($rosterRows).'</sheetData></worksheet>');
        $archive->close();

        return UploadedFile::fake()->createWithContent('Template Nilai.xlsx', file_get_contents($path));
    } finally {
        unlink($path);
    }
}

function rosterRow(int $row, string $nim, string $name = 'Mahasiswa Demo'): string
{
    $name = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');

    return <<<XML
        <row r="{$row}">
            <c r="B{$row}" t="inlineStr"><is><t>{$nim}</t></is></c>
            <c r="C{$row}" t="inlineStr"><is><t>{$name}</t></is></c>
            <c r="D{$row}"><f>SUM(1,2)</f><v>3</v></c>
        </row>
        XML;
}

function rosterPreviewUrl(TestResponse $upload): string
{
    $upload->assertRedirect();
    $sessionCookie = config('session.cookie');
    test()->withCookie($sessionCookie, $upload->getCookie($sessionCookie)->getValue());

    return $upload->headers->get('Location');
}

test('the class list links to the Excel import screen', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->get(route('classes.index'))->assertOk()->assertSee('Impor Excel');

    $this->get(route('roster-import.create'))->assertOk()->assertSee('Tinjau impor');
});

test('nonadmins cannot upload roster workbooks', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('roster-import.store'), ['workbook' => rosterWorkbook([rosterRow(8, '00123')])])
        ->assertForbidden();

    $this->assertDatabaseEmpty('students');
});

test('the upload rejects a file that is not a workbook', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->from(route('roster-import.create'))
        ->post(route('roster-import.store'), ['workbook' => UploadedFile::fake()->createWithContent('wrong.xlsx', 'test')])
        ->assertRedirectToRoute('roster-import.create')
        ->assertSessionHasErrors('workbook');

    $this->assertDatabaseEmpty('course_classes');
});

test('preview writes nothing and confirmation imports formatted NIMs and shared names', function () {
    $this->actingAs(User::factory()->admin()->create());

    $upload = $this->post(route('roster-import.store'), [
        'workbook' => rosterWorkbook([
            '<row r="8"><c r="B8" s="1"><v>123</v></c><c r="C8" t="s"><v>2</v></c></row>',
            '<row r="9"><c r="B9" s="1"/><c r="C9" t="inlineStr"><is><t/></is></c></row>',
            rosterRow(10, '000123'),
            rosterRow(11, '004567', 'Mahasiswa Berikutnya'),
        ]),
    ]);

    $this->assertDatabaseEmpty('students');
    $this->assertDatabaseEmpty('course_classes');
    $preview = rosterPreviewUrl($upload);
    $this->get($preview)->assertOk()->assertSee('000123')->assertSee('Mahasiswa Demo')
        ->assertSee('Duplikat baris 8.')->assertSee('Konfirmasi impor');

    $confirmation = $this->post($preview);
    $class = CourseClass::where('class_code', '2026/1/DEMO-100-L')->sole();
    $confirmation->assertRedirectToRoute('classes.show', $class);
    expect($class->lecturer_name)->toBe('Dosen Demo');
    $this->assertDatabaseHas('students', ['nim' => '000123', 'name' => 'Mahasiswa Demo']);
    $this->assertDatabaseHas('students', ['nim' => '004567', 'name' => 'Mahasiswa Berikutnya']);
    $this->assertDatabaseCount('enrollments', 2);
    $this->post($preview)->assertRedirectToRoute('roster-import.create');
});

test('reimport reuses manually entered records and preserves other class memberships', function () {
    $student = Student::factory()->create(['nim' => '000801', 'name' => 'Mahasiswa Demo']);
    $otherStudent = Student::factory()->create();
    $class = CourseClass::factory()->create(['class_code' => '2026/1/DEMO-100-L', 'section' => 'L']);
    $otherClass = CourseClass::factory()->create(['class_code' => '2026/1/DEMO-200-L', 'section' => 'L']);
    $ended = Enrollment::factory()->create(['course_class_id' => $class->id, 'student_id' => $student->id, 'ended_at' => now()]);
    Enrollment::factory()->create(['course_class_id' => $class->id, 'student_id' => $otherStudent->id]);
    Enrollment::factory()->create(['course_class_id' => $otherClass->id, 'student_id' => $student->id]);
    $this->actingAs(User::factory()->admin()->create());

    foreach (range(1, 2) as $attempt) {
        $upload = $this->post(route('roster-import.store'), ['workbook' => rosterWorkbook([rosterRow(8, $student->nim)])]);
        $preview = rosterPreviewUrl($upload);

        $this->get($preview)->assertOk()->assertSee('Kelas yang sudah ada')
            ->assertSee($attempt === 1 ? 'Pendaftaran diaktifkan kembali' : 'Sudah terdaftar');
        $this->post($preview)->assertRedirectToRoute('classes.show', $class);
    }

    expect($ended->fresh()->ended_at)->toBeNull();
    expect($student->courseClasses()->count())->toBe(2);
    expect($class->students()->count())->toBe(2);
    $this->assertDatabaseCount('course_classes', 2);
    $this->assertDatabaseCount('students', 2);
    $this->assertDatabaseCount('enrollments', 3);
});

test('student name conflicts require explicit permission to update the saved name', function (bool $updateNames, string $expectedName) {
    $student = Student::factory()->create(['nim' => '000801', 'name' => 'Nama Lama']);
    $this->actingAs(User::factory()->admin()->create());

    $upload = $this->post(route('roster-import.store'), ['workbook' => rosterWorkbook([rosterRow(8, $student->nim, 'Nama Baru')])]);
    $preview = rosterPreviewUrl($upload);

    $this->get($preview)->assertOk()->assertSee('Nama tersimpan: Nama Lama')->assertSee('Nama Baru');
    $this->post($preview, $updateNames ? ['update_names' => '1'] : [])->assertRedirect();

    $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => $expectedName]);
    $this->assertDatabaseCount('enrollments', 1);
})->with([
    'default keeps saved name' => [false, 'Nama Lama'],
    'checked permits change' => [true, 'Nama Baru'],
]);

test('a malformed roster row blocks the whole import', function () {
    $this->actingAs(User::factory()->admin()->create());

    $upload = $this->post(route('roster-import.store'), [
        'workbook' => rosterWorkbook([
            rosterRow(8, '123'),
            '<row r="9"><c r="B9"><v>1234567890123456</v></c><c r="C9" t="s"><v>2</v></c></row>',
        ]),
    ]);
    $preview = rosterPreviewUrl($upload);
    $this->get($preview)->assertOk()->assertSee('Baris 9.')->assertDontSee('Konfirmasi impor');
    $this->post($preview)->assertRedirect($preview)->assertSessionHasErrors('import');

    $this->assertDatabaseEmpty('course_classes');
    $this->assertDatabaseEmpty('students');
});

test('archived roster records are flagged before confirmation', function () {
    $class = CourseClass::factory()->create(['class_code' => '2026/1/DEMO-100-L']);
    $student = Student::factory()->create(['nim' => '000801']);
    $class->delete();
    $student->delete();
    $this->actingAs(User::factory()->admin()->create());

    $upload = $this->post(route('roster-import.store'), ['workbook' => rosterWorkbook([rosterRow(8, $student->nim)])]);
    $preview = rosterPreviewUrl($upload);
    $this->get($preview)->assertOk()->assertSee('Kelas ini diarsipkan.')->assertSee('Mahasiswa ini diarsipkan.');
    $this->post($preview)->assertRedirect($preview)->assertSessionHasErrors('import');

    $this->assertDatabaseEmpty('enrollments');
});

test('a changed student requires a new preview before any results are saved', function () {
    $student = Student::factory()->create(['nim' => '000801', 'name' => 'Nama Awal']);
    $this->actingAs(User::factory()->admin()->create());

    $upload = $this->post(route('roster-import.store'), ['workbook' => rosterWorkbook([rosterRow(8, $student->nim)])]);
    $preview = rosterPreviewUrl($upload);
    $student->update(['name' => 'Koreksi Manual']);
    $this->post($preview, ['update_names' => '1'])->assertRedirectToRoute('roster-import.create')
        ->assertSessionHasErrors(['workbook' => 'Data berubah sejak pratinjau. Unggah ulang workbook untuk meninjau perubahan.']);

    $this->assertDatabaseHas('students', ['id' => $student->id, 'name' => 'Koreksi Manual']);
    $this->assertDatabaseEmpty('course_classes');
    $this->assertDatabaseEmpty('enrollments');
});

test('a different admin cannot read or confirm another admin preview', function () {
    $this->actingAs(User::factory()->admin()->create());
    $upload = $this->post(route('roster-import.store'), ['workbook' => rosterWorkbook([rosterRow(8, '00123')])]);
    $preview = rosterPreviewUrl($upload);

    $this->actingAs(User::factory()->admin()->create());
    $this->get($preview)->assertRedirectToRoute('roster-import.create');
    $this->post($preview)->assertRedirectToRoute('roster-import.create');

    $this->assertDatabaseEmpty('students');
});

test('canceling a preview discards the draft without importing', function () {
    $this->actingAs(User::factory()->admin()->create());
    $upload = $this->post(route('roster-import.store'), ['workbook' => rosterWorkbook([rosterRow(8, '00123')])]);
    $preview = rosterPreviewUrl($upload);

    $this->delete($preview)->assertRedirectToRoute('roster-import.create');
    $this->post($preview)->assertRedirectToRoute('roster-import.create');

    $this->assertDatabaseEmpty('students');
});
