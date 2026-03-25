<?php

namespace App\Http\Requests\Company;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCompanyRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'legal_name' => ['nullable', 'string', 'max:255'],
            'inn' => ['nullable', 'string', 'max:20', 'unique:companies,inn,' . $this->company->id],
            'website' => ['nullable', 'url', 'max:500'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'employees_count' => ['nullable', 'integer', 'min:0'],
            'industry' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'custom_fields' => ['nullable', 'array'],
        ];
    }
}
