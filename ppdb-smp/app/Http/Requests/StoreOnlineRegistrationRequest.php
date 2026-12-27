<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreOnlineRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'pathway_id' => ['required', 'integer', Rule::exists('selection_pathways', 'id')->where('active', true)],
            'form_data' => ['required', 'array'],
            'form_data.full_name' => ['required', 'string', 'max:150'],
            'form_data.gender' => ['required', 'in:Laki-laki,Perempuan'],
            'form_data.nisn' => ['required', 'digits:10'],
            'form_data.nik' => ['required', 'digits:16'],
            'form_data.family_card_number' => ['required', 'digits:16'],
            'form_data.birth_place' => ['required', 'string', 'max:100'],
            'form_data.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'form_data.religion' => ['required', 'string', 'max:30'],
            'form_data.address' => ['required', 'string', 'max:1000'],
            'form_data.hamlet' => ['nullable', 'string', 'max:100'],
            'form_data.village' => ['required', 'string', 'max:100'],
            'form_data.district' => ['required', 'string', 'max:100'],
            'form_data.regency' => ['required', 'string', 'max:100'],
            'form_data.province' => ['required', 'string', 'max:100'],
            'form_data.postal_code' => ['nullable', 'digits_between:5,6'],
            'form_data.birth_order' => ['required', 'integer', 'min:1', 'max:30'],
            'form_data.sibling_count' => ['required', 'integer', 'min:0', 'max:30'],
            'form_data.height_cm' => ['nullable', 'numeric', 'min:30', 'max:250'],
            'form_data.weight_kg' => ['nullable', 'numeric', 'min:5', 'max:300'],
            'form_data.previous_school' => ['required', 'string', 'max:200'],
            'form_data.previous_school_address' => ['nullable', 'string', 'max:1000'],
            'form_data.mother_name' => ['required', 'string', 'max:150'],
            'form_data.mother_nik' => ['required', 'digits:16'],
            'form_data.mother_job' => ['required', 'string', 'max:100'],
            'form_data.mother_education' => ['nullable', 'string', 'max:100'],
            'form_data.mother_phone' => ['required', 'string', 'max:30'],
            'form_data.father_name' => ['required', 'string', 'max:150'],
            'form_data.father_nik' => ['required', 'digits:16'],
            'form_data.father_job' => ['required', 'string', 'max:100'],
            'form_data.father_education' => ['nullable', 'string', 'max:100'],
            'form_data.father_phone' => ['required', 'string', 'max:30'],
            'form_data.guardian_name' => ['nullable', 'string', 'max:150'],
            'form_data.guardian_phone' => ['nullable', 'string', 'max:30'],
            'form_data.special_needs' => ['required', 'boolean'],
            'form_data.special_needs_detail' => ['nullable', 'required_if:form_data.special_needs,1', 'string', 'max:500'],
            'form_data.medical_history' => ['required', 'boolean'],
            'form_data.medical_history_detail' => ['nullable', 'required_if:form_data.medical_history,1', 'string', 'max:500'],
            'form_data.achievements' => ['nullable', 'string', 'max:1000'],
            'form_data.information_source' => ['nullable', 'string', 'max:100'],
            'form_data.uniform_size' => ['nullable', 'string', 'max:10'],
            'form_data.monthly_income' => ['nullable', 'string', 'max:50'],
            'form_data.parent_email' => ['nullable', 'email', 'max:255'],
            'declaration' => ['accepted'],
            'documents' => ['required', 'array'],
            'documents.photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png', 'max:5120'],
            'documents.birth_certificate' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.family_card' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.parent_id' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.elementary_diploma' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.achievement_certificate' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.aid_card' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
