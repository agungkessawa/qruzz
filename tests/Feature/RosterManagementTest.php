<?php

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

test('guests must sign in to see a class roster', function () {
    $courseClass = CourseClass::factory()->create();

    $this->get(route('classes.show', $courseClass))->assertRedirectToRoute('login');
});

test('nonadmins cannot view the student directory', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('students.index'))
        ->assertForbidden();
});

test('an admin can create different courses with the same section', function () {
    $existing = CourseClass::factory()->create(['class_code' => '2026/1/DEMO-100-L', 'section' => 'L']);
    $this->actingAs(User::factory()->admin()->create());

    $response = $this->post(route('classes.store'), [
        'class_code' => '2026/1/demo-200-l',
        'course_name' => 'Analisis Sistem',
        'section' => $existing->section,
        'lecturer_name' => 'Dosen Demo',
    ]);

    $courseClass = CourseClass::where('class_code', '2026/1/DEMO-200-L')->sole();
    $response->assertRedirectToRoute('classes.show', $courseClass);
    expect($courseClass->section)->toBe('L');
    expect($courseClass->lecturer_name)->toBe('Dosen Demo');
});

test('an admin can edit a class with its current class code', function () {
    $courseClass = CourseClass::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->patch(route('classes.update', $courseClass), [
        'class_code' => $courseClass->class_code,
        'course_name' => 'Analisis Sistem Baru',
        'section' => $courseClass->section,
    ])->assertRedirectToRoute('classes.show', $courseClass);

    $this->assertDatabaseHas('course_classes', ['id' => $courseClass->id, 'course_name' => 'Analisis Sistem Baru']);
});

test('an archived class code stays reserved', function () {
    $courseClass = CourseClass::factory()->create();
    $courseClass->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->from(route('classes.create'))
        ->post(route('classes.store'), [
            'class_code' => strtolower($courseClass->class_code),
            'course_name' => 'Kelas Baru',
            'section' => 'L',
        ])->assertRedirectToRoute('classes.create')
        ->assertSessionHasErrors(['class_code' => 'Kelas ID ini sudah digunakan. Periksa juga kelas yang diarsipkan.']);

    $this->assertDatabaseCount('course_classes', 1);
});

test('an admin can archive a class and restore its roster', function () {
    $courseClass = CourseClass::factory()->create();
    $student = Student::factory()->create();
    $enrollment = Enrollment::factory()->create(['course_class_id' => $courseClass->id, 'student_id' => $student->id]);
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('classes.destroy', $courseClass))->assertRedirectToRoute('classes.index');
    $this->get(route('classes.show', $courseClass))->assertNotFound();
    $this->get(route('classes.index', ['archived' => 1]))->assertOk()->assertSee($courseClass->class_code);

    $this->patch(route('classes.restore', $courseClass))->assertRedirectToRoute('classes.show', $courseClass);
    $this->get(route('classes.show', $courseClass))->assertOk()->assertSee($student->nim);
    $this->assertModelExists($enrollment);
});

test('manually creating a student preserves leading zeros', function () {
    $this->actingAs(User::factory()->admin()->create());

    $this->post(route('students.store'), ['nim' => '0012345', 'name' => 'Mahasiswa Demo'])
        ->assertRedirectToRoute('students.index');

    $this->assertDatabaseHas('students', ['nim' => '0012345', 'name' => 'Mahasiswa Demo']);
});

test('an admin can correct a student name without changing the NIM', function () {
    $student = Student::factory()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('students.update', $student), ['nim' => $student->nim, 'name' => 'Nama Dikoreksi'])
        ->assertRedirectToRoute('students.index');

    $this->assertDatabaseHas('students', ['id' => $student->id, 'nim' => $student->nim, 'name' => 'Nama Dikoreksi']);
});

test('the student form explains malformed NIMs and preserves the form', function () {
    $this->actingAs(User::factory()->admin()->create())->from(route('students.create'))
        ->post(route('students.store'), ['nim' => '00A123', 'name' => 'Mahasiswa Demo'])
        ->assertRedirectToRoute('students.create')
        ->assertSessionHasErrors(['nim' => 'NIM hanya boleh berisi angka.']);

    $this->assertDatabaseEmpty('students');
});

test('an archived student NIM stays reserved', function () {
    $student = Student::factory()->create();
    $student->delete();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('students.store'), ['nim' => $student->nim, 'name' => 'Mahasiswa Lain'])
        ->assertSessionHasErrors(['nim' => 'NIM ini sudah digunakan. Periksa juga mahasiswa yang diarsipkan.']);

    $this->assertDatabaseCount('students', 1);
});

test('the same student can enroll in multiple classes and be removed from one', function () {
    $student = Student::factory()->create();
    [$firstClass, $secondClass] = CourseClass::factory()->count(2)->create();
    $this->actingAs(User::factory()->admin()->create());

    foreach ([$firstClass, $secondClass, $firstClass] as $courseClass) {
        $this->post(route('classes.enrollments.store', $courseClass), ['nim' => $student->nim])
            ->assertRedirectToRoute('classes.show', $courseClass);
    }

    $this->delete(route('classes.enrollments.destroy', [$firstClass, $student]))
        ->assertRedirectToRoute('classes.show', $firstClass);
    $this->assertDatabaseCount('enrollments', 2);
    expect($student->courseClasses()->pluck('course_classes.id')->all())->toBe([$secondClass->id]);
    $this->get(route('classes.show', $firstClass))->assertOk()->assertDontSee($student->nim);

    $this->post(route('classes.enrollments.store', $firstClass), ['nim' => $student->nim])
        ->assertRedirectToRoute('classes.show', $firstClass);
    $this->assertDatabaseCount('enrollments', 2);
    $this->assertDatabaseHas('enrollments', [
        'course_class_id' => $firstClass->id,
        'student_id' => $student->id,
        'ended_at' => null,
    ]);
});

test('an archived student is hidden from the active roster until restored', function () {
    $courseClass = CourseClass::factory()->create();
    $student = Student::factory()->create();
    Enrollment::factory()->create(['course_class_id' => $courseClass->id, 'student_id' => $student->id]);
    $this->actingAs(User::factory()->admin()->create());

    $this->delete(route('students.destroy', $student))->assertRedirectToRoute('students.index');
    $this->get(route('classes.show', $courseClass))->assertOk()->assertDontSee($student->nim);
    $this->post(route('classes.enrollments.store', $courseClass), ['nim' => $student->nim])
        ->assertSessionHasErrors(['nim' => 'NIM tidak ditemukan dalam daftar mahasiswa aktif.']);

    $this->patch(route('students.restore', $student))->assertRedirectToRoute('students.index');
    $this->get(route('classes.show', $courseClass))->assertOk()->assertSee($student->nim);
    $this->assertDatabaseCount('enrollments', 1);
});

test('student names render as text in the directory', function () {
    $student = Student::factory()->create(['name' => '<script>classRoster()</script>']);

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('students.index'))
        ->assertOk()
        ->assertSee($student->name)
        ->assertDontSee($student->name, false);
});

test('an admin can open the create and edit forms', function () {
    $student = Student::factory()->create();
    $courseClass = CourseClass::factory()->create();
    $this->actingAs(User::factory()->admin()->create());

    $this->get(route('classes.create'))->assertOk()->assertSee('Tambah kelas');
    $this->get(route('classes.edit', $courseClass))->assertOk()->assertSee($courseClass->class_code);
    $this->get(route('students.create'))->assertOk()->assertSee('Tambah mahasiswa');
    $this->get(route('students.edit', $student))->assertOk()->assertSee($student->nim);
});
