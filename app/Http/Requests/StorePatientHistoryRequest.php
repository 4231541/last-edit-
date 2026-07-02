<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePatientHistoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'patient_id' => ['required', 'integer', Rule::exists('patients', 'id')],
            'visit_id' => ['required', 'integer', Rule::exists('appointments', 'id')],
            'doctor_id' => ['required', 'integer', Rule::exists('doctors', 'id')],
            'history_text' => ['required', 'string', 'min:2', 'max:5000'],
        ];
    }
}
