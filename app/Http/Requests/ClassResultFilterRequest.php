<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ClassResultFilterRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'game_id' => [
                'nullable',
                'integer',
                Rule::exists('live_games', 'id')
                    ->where('course_class_id', $this->route('courseClass')->id)
                    ->where('host_id', $this->user()->id)
                    ->where('state', 'finished')
                    ->whereNotNull('revealed_at_ms'),
            ],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('from'), ['after_or_equal:from'])],
        ];
    }

    public function messages(): array
    {
        return [
            'game_id.*' => 'Pilih permainan yang sudah selesai di kelas ini.',
            'from.date_format' => 'Tanggal mulai tidak valid.',
            'to.date_format' => 'Tanggal akhir tidak valid.',
            'to.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal mulai.',
        ];
    }

    protected function getRedirectUrl(): string
    {
        return route('classes.results.show', $this->route('courseClass'));
    }
}
