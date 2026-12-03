<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\Enrollment;
use App\Models\Student;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RosterImport
{
    /**
     * @param  array{sheet: string, class: array, students: list<array{row: int, nim: string, name: string}>, issues: list<array{row: int, message: string, blocking: bool}>}  $workbook
     */
    public function preview(array $workbook, bool $lock = false): array
    {
        $class = CourseClass::withTrashed()
            ->where('class_code', $workbook['class']['class_code'])
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->first();

        $students = Student::withTrashed()
            ->whereIn('nim', array_column($workbook['students'], 'nim'))
            ->orderBy('nim')
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()
            ->keyBy('nim');

        $enrollments = $class === null ? collect() : Enrollment::query()
            ->where('course_class_id', $class->id)
            ->whereIn('student_id', $students->pluck('id'))
            ->when($lock, fn ($query) => $query->lockForUpdate())
            ->get()
            ->keyBy('student_id');

        $issues = $workbook['issues'];

        if ($class?->trashed()) {
            $issues[] = ['row' => 1, 'message' => 'Kelas ini diarsipkan. Pulihkan kelas sebelum mengimpor.', 'blocking' => true];
        }

        $rows = [];
        $counts = ['new' => 0, 'existing' => 0, 'add' => 0, 'reactivate' => 0, 'enrolled' => 0, 'conflict' => 0];

        foreach ($workbook['students'] as $row) {
            $student = $students->get($row['nim']);
            $enrollment = $student === null ? null : $enrollments->get($student->id);
            $conflict = $student !== null && $this->normalizedName($student->name) !== $this->normalizedName($row['name']);
            $membership = match (true) {
                $enrollment === null => 'add',
                $enrollment->ended_at !== null => 'reactivate',
                default => 'enrolled',
            };

            if ($student?->trashed()) {
                $issues[] = ['row' => $row['row'], 'message' => 'Mahasiswa ini diarsipkan. Pulihkan data mahasiswa sebelum mengimpor.', 'blocking' => true];
            }

            $counts[$student === null ? 'new' : 'existing']++;
            $counts[$membership]++;
            $counts['conflict'] += (int) $conflict;
            $rows[] = [
                ...$row,
                'student_id' => $student?->id,
                'saved_name' => $student?->name,
                'conflict' => $conflict,
                'membership' => $membership,
            ];
        }

        return [
            'class_id' => $class?->id,
            'saved_class' => $class?->only(array_keys($workbook['class'])),
            'counts' => $counts,
            'rows' => $rows,
            'issues' => $issues,
            'blocked' => in_array(true, array_column($issues, 'blocking'), true),
        ];
    }

    /**
     * @param  array{sheet: string, class: array, students: list<array{row: int, nim: string, name: string}>, issues: list<array{row: int, message: string, blocking: bool}>}  $workbook
     */
    public function confirm(array $workbook, array $reviewed, bool $updateNames): CourseClass
    {
        return DB::transaction(function () use ($workbook, $reviewed, $updateNames): CourseClass {
            $current = $this->preview($workbook, lock: true);

            if ($current['blocked'] || $current !== $reviewed) {
                throw new DomainException('Data berubah sejak pratinjau. Unggah ulang workbook untuk meninjau perubahan.');
            }

            $courseClass = $current['class_id'] === null
                ? new CourseClass
                : CourseClass::findOrFail($current['class_id']);
            $courseClass->fill($workbook['class'])->save();

            $memberships = [];

            foreach ($current['rows'] as $row) {
                $studentId = $row['student_id'];

                if ($studentId === null) {
                    $studentId = Student::create(['nim' => $row['nim'], 'name' => $row['name']])->id;
                } elseif ($row['conflict'] && $updateNames) {
                    Student::whereKey($studentId)->update(['name' => $row['name']]);
                }

                if ($row['membership'] !== 'enrolled') {
                    $memberships[] = [
                        'course_class_id' => $courseClass->id,
                        'student_id' => $studentId,
                        'ended_at' => null,
                    ];
                }
            }

            if ($memberships !== []) {
                Enrollment::upsert($memberships, ['course_class_id', 'student_id'], ['ended_at']);
            }

            return $courseClass;
        }, attempts: 3);
    }

    private function normalizedName(string $name): string
    {
        return Str::lower(Str::squish($name));
    }
}
