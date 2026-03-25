<?php

namespace App\Http\Requests\Domain;

use App\Domain\Seo\DomainStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreateDomainRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i', 'unique:domains,name'],
            'status' => ['nullable', new Enum(DomainStatus::class)],
            'registered_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:registered_at'],
            'recovered_at' => ['nullable', 'date'],
            'monitor_enabled' => ['nullable', 'boolean'],
            'ahrefs_target' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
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
