<?php

namespace App\Http\Requests;

use App\Models\QuizQuestion;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class SaveQuizQuestionRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'prompt' => ['required', 'string', 'max:2000'],
            'option_a' => ['required', 'string', 'max:255'],
            'option_b' => ['required', 'string', 'max:255'],
            'option_c' => ['required', 'string', 'max:255'],
            'option_d' => ['required', 'string', 'max:255'],
            'correct_option' => ['required', 'string', Rule::in(QuizQuestion::OPTIONS)],
            'duration_seconds' => ['required', 'integer', 'between:1,300'],
            'image' => [
                'nullable',
                Rule::prohibitedIf($this->boolean('remove_image')),
                'mimes:jpg,jpeg,png,webp',
                File::image()->max('2mb')->dimensions(Rule::dimensions()->maxWidth(4096)->maxHeight(4096)),
            ],
            'image_alt' => [
                Rule::requiredIf($this->hasFile('image') || ($this->route('question')?->image_path !== null && ! $this->boolean('remove_image'))),
                'nullable',
                'string',
                'max:255',
            ],
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $seen = [];

                foreach (QuizQuestion::OPTIONS as $option) {
                    $field = 'option_'.strtolower($option);

                    if ($validator->errors()->has($field)) {
                        continue;
                    }

                    $normalized = Str::lower(Str::squish($this->input($field)));

                    if (isset($seen[$normalized])) {
                        $validator->errors()->add($field, "Pilihan {$option} harus berbeda dari pilihan {$seen[$normalized]}.");
                    }

                    $seen[$normalized] = $option;
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'required' => ':attribute wajib diisi.',
            'correct_option.in' => 'Pilih satu jawaban benar dari A, B, C, atau D.',
            'duration_seconds.integer' => 'Batas waktu harus berupa bilangan bulat.',
            'duration_seconds.between' => 'Batas waktu harus antara 1 dan 300 detik.',
            'max.string' => ':attribute maksimal :max karakter.',
            'string' => ':attribute harus berupa teks.',
            'image.prohibited' => 'Pilih untuk mengganti atau menghapus gambar.',
            'image.*' => 'Gunakan gambar JPG, PNG, atau WebP hingga 2 MB dan 4096 × 4096 piksel.',
            'remove_image.boolean' => 'Pilihan untuk menghapus gambar tidak valid.',
        ];
    }

    public function attributes(): array
    {
        return [
            'prompt' => 'Pertanyaan',
            'option_a' => 'Pilihan A',
            'option_b' => 'Pilihan B',
            'option_c' => 'Pilihan C',
            'option_d' => 'Pilihan D',
            'correct_option' => 'Jawaban benar',
            'duration_seconds' => 'Batas waktu',
            'image_alt' => 'Deskripsi gambar',
        ];
    }

    /** @return array{prompt: string, options: array<string, string>, correct_option: string, duration_seconds: int, image_alt: ?string} */
    public function questionAttributes(): array
    {
        $data = $this->validated();

        return [
            'prompt' => $data['prompt'],
            'options' => ['A' => $data['option_a'], 'B' => $data['option_b'], 'C' => $data['option_c'], 'D' => $data['option_d']],
            'correct_option' => $data['correct_option'],
            'duration_seconds' => (int) $data['duration_seconds'],
            'image_alt' => $data['image_alt'] ?? null,
        ];
    }
}
