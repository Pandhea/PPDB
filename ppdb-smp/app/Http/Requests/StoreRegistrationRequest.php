<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'nik' => ['required', 'digits:16'],
            'nisn' => ['required', 'digits:10'],
            'mother_name' => ['required', 'string', 'max:255'],
            'mother_nik' => ['required', 'digits:16'],
            'mother_job' => ['required', 'string', 'max:255'],
            'mother_phone' => ['required', 'string', 'max:20'],
            'father_name' => ['required', 'string', 'max:255'],
            'father_nik' => ['required', 'digits:16'],
            'father_job' => ['required', 'string', 'max:255'],
            'father_phone' => ['required', 'string', 'max:20'],
            'scores' => ['required', 'array', 'size:5'],
            'scores.*.semester' => ['required', 'integer', 'between:1,5', 'distinct'],
            'scores.*.average_score' => ['required', 'numeric', 'between:0,100'],
            'doc_akta' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'doc_kk' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'doc_ijazah_skl' => ['required', 'file', 'mimes:pdf', 'max:10240'],
            'doc_rapor' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }
}
