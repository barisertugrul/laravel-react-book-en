<?php

namespace App\Http\Requests;

use App\Enums\ContactType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(ContactType::class)],
            'name' => ['required', 'string', 'max:150'],
            // Tax IDs vary by country (an EIN in the US, a VAT number in Europe): a loose format
            'tax_number' => ['nullable', 'regex:/^[A-Za-z0-9 -]{5,20}$/'],
            'tax_office' => ['nullable', 'string', 'max:80'],
            'email' => ['nullable', 'email', 'max:120'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['tax_number.regex' => 'The tax ID can contain 5 to 20 letters, digits, spaces or dashes.'];
    }
}
