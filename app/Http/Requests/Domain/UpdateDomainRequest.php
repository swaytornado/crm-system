<?php

namespace App\Http\Requests\Domain;

use App\Domain\Seo\DomainStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class UpdateDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:255', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i', 'unique:domains,name,' . $this->route('domain')],
            'status' => ['sometimes', new Enum(DomainStatus::class)],
            'registered_at' => ['sometimes', 'nullable', 'date'],
            'expires_at' => ['sometimes', 'nullable', 'date', 'after:registered_at'],
            'recovered_at' => ['sometimes', 'nullable', 'date'],
            'monitor_enabled' => ['sometimes', 'boolean'],
            'ahrefs_target' => ['sometimes', 'nullable', 'string', 'max:255'],
            'tags' => ['sometimes', 'nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:5000'],
            'project_id' => ['sometimes', 'nullable', 'integer', 'exists:projects,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.regex' => 'Домен должен быть в формате example.com',
            'name.unique' => 'Домен уже существует в системе',
            'expires_at.after' => 'Дата истечения должна быть после регистрации',
        ];
    }
}
