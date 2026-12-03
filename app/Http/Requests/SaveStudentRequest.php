<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveStudentRequest extends FormRequest
{
    public function rules(): array
    {
        $uniqueNim = Rule::unique('students', 'nim');

        if ($student = $this->route('student')) {
            $uniqueNim->ignore($student);
        }

        return [
            'nim' => ['required', 'string', 'max:32', 'regex:/\A[0-9]+\z/', $uniqueNim],
            'name' => ['required', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'nim.unique' => 'NIM ini sudah digunakan. Periksa juga mahasiswa yang diarsipkan.',
            'nim.regex' => 'NIM hanya boleh berisi angka.',
            'required' => ':attribute wajib diisi.',
            'string' => ':attribute harus berupa teks.',
            'max.string' => ':attribute maksimal :max karakter.',
        ];
    }

    public function attributes(): array
    {
        return ['nim' => 'NIM', 'name' => 'Nama'];
    }
}
