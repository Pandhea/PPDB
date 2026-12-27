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
            'form_data.birth_place' => ['required', 'string', 'max:100'],
            'form_data.birth_date' => ['required', 'date', 'before_or_equal:today'],
            'form_data.religion' => ['required', 'string', 'max:30'],
            'form_data.email' => ['required', 'email', 'max:255'],
            'form_data.phone' => ['required', 'string', 'max:30'],
            'form_data.address' => ['required', 'string', 'max:1000'],
            'form_data.village' => ['required', 'string', 'max:100'],
            'form_data.district' => ['required', 'string', 'max:100'],
            'form_data.regency' => ['required', 'string', 'max:100'],
            'form_data.province' => ['required', 'string', 'max:100'],
            'form_data.postal_code' => ['nullable', 'digits_between:5,6'],
            'form_data.previous_school' => ['required', 'string', 'max:200'],
            'form_data.previous_school_address' => ['nullable', 'string', 'max:1000'],
            'form_data.mother_name' => ['required', 'string', 'max:150'],
            'form_data.mother_nik' => ['nullable', 'digits:16'],
            'form_data.mother_job' => ['nullable', 'string', 'max:100'],
            'form_data.mother_phone' => ['required', 'string', 'max:30'],
            'form_data.father_name' => ['required', 'string', 'max:150'],
            'form_data.father_nik' => ['nullable', 'digits:16'],
            'form_data.father_job' => ['nullable', 'string', 'max:100'],
            'form_data.father_phone' => ['required', 'string', 'max:30'],
            'form_data.using_kip' => ['required', 'boolean'],
            'form_data.kip_number' => ['nullable', 'required_if:form_data.using_kip,1', 'string', 'max:50'],
            'form_data.special_needs' => ['required', 'boolean'],
            'form_data.special_needs_detail' => ['nullable', 'required_if:form_data.special_needs,1', 'string', 'max:500'],
            'form_data.height_cm' => ['nullable', 'numeric', 'min:30', 'max:250'],
            'form_data.weight_kg' => ['nullable', 'numeric', 'min:5', 'max:300'],
            'form_data.distance_to_school_km' => ['nullable', 'numeric', 'min:0', 'max:500'],
            'form_data.transportation' => ['nullable', 'string', 'max:100'],
            'form_data.monthly_income' => ['nullable', 'string', 'max:50'],
            'declaration' => ['accepted'],
            'documents' => ['required', 'array'],
            'documents.family_card' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.school_certificate' => ['required', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.kip' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'documents.sktm' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];
    }
}
