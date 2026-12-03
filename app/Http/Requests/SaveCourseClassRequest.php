<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SaveCourseClassRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $classCode = $this->input('class_code');

        if (is_string($classCode)) {
            $this->merge(['class_code' => Str::upper($classCode)]);
        }
    }

    public function rules(): array
    {
        $uniqueClassCode = Rule::unique('course_classes', 'class_code');

        if ($courseClass = $this->route('courseClass')) {
            $uniqueClassCode->ignore($courseClass);
        }

        return [
            'class_code' => ['required', 'string', 'max:100', $uniqueClassCode],
            'course_name' => ['required', 'string', 'max:255'],
            'section' => ['required', 'string', 'max:30'],
            'lecturer_name' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'class_code.unique' => 'Kelas ID ini sudah digunakan. Periksa juga kelas yang diarsipkan.',
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return [
            'class_code' => 'Kelas ID',
            'course_name' => 'Nama mata kuliah',
            'section' => 'Kelas',
            'lecturer_name' => 'Dosen pengampu',
        ];
    }
}
