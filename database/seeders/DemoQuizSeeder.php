<?php

namespace Database\Seeders;

use App\Models\QuizQuestion;
use App\Models\QuizTemplate;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoQuizSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::where('is_admin', true)->orderBy('id')->first();

        if ($admin === null) {
            $this->command?->warn('Buat akun admin sebelum menambahkan kuis contoh.');

            return;
        }

        DB::transaction(function () use ($admin): void {
            User::query()->lockForUpdate()->findOrFail($admin->id);
            $quiz = QuizTemplate::withTrashed()->where('created_by', $admin->id)->firstOrNew(['title' => 'Kuis Contoh Pemrograman Web']);

            if ($quiz->exists) {
                return;
            }

            $quiz->created_by = $admin->id;
            $quiz->save();

            $quiz->questions()->createMany([
                [
                    'position' => 1,
                    'prompt' => 'Manakah yang merupakan framework aplikasi web berbasis PHP?',
                    'options' => ['A' => 'CSS', 'B' => 'Laravel', 'C' => 'HTML', 'D' => 'MySQL'],
                    'correct_option' => 'B',
                    'duration_seconds' => QuizQuestion::DEFAULT_DURATION_SECONDS,
                ],
                [
                    'position' => 2,
                    'prompt' => 'Metode HTTP apa yang umumnya digunakan untuk mengirim formulir pembuatan data?',
                    'options' => ['A' => 'HEAD', 'B' => 'DELETE', 'C' => 'GET', 'D' => 'POST'],
                    'correct_option' => 'D',
                    'duration_seconds' => QuizQuestion::DEFAULT_DURATION_SECONDS,
                ],
            ]);
        });
    }
}
