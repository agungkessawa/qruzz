<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class PreviewRosterImportRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'workbook' => ['required', 'extensions:xlsx', File::types(['xlsx', 'zip'])->max('2mb')],
        ];
    }

    public function messages(): array
    {
        return ['workbook.*' => 'Pilih berkas Template Nilai dalam format XLSX dengan ukuran maksimal 2 MB.'];
    }
}
