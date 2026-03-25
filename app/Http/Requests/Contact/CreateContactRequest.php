<?php

namespace App\Http\Requests\Contact;

use App\Domain\Contact\ContactStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Enum;

class CreateContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // Policy check
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255', 'unique:contacts,email'],
            'phone' => ['nullable', 'string', 'max:50'],
            'position' => ['nullable', 'string', 'max:150'],
            'telegram' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', new Enum(ContactStatus::class)],
            'birthdate' => ['nullable', 'date'],
            'description' => ['nullable', 'string'],
            'company_id' => ['nullable', 'exists:companies,id'],
            'assigned_to' => ['nullable', 'exists:users,id'],
            'custom_fields' => ['nullable', 'array'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['string', 'max:50'],
        ];
    }
}
