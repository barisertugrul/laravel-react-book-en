<?php

namespace App\Http\Requests;

use App\Enums\InvoiceType;
use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'type' => ['required', Rule::enum(InvoiceType::class)],
            'contact_id' => ['required', 'exists:contacts,id'],
            'issue_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:issue_date'],
            'notes' => ['nullable', 'string', 'max:500'],
            'lines' => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.description' => ['required', 'string', 'max:200'],
            // The upper limits keep price × quantity below PHP's integer limit (9.2 × 10¹⁸).
            'lines.*.quantity' => ['required', 'regex:/^\d{1,5}(\.\d{1,3})?$/', 'not_regex:/^0+(\.0+)?$/'],
            'lines.*.unit_price' => ['required', 'regex:/^\d{1,8}(\.\d{1,2})?$/'],
            'lines.*.discount_rate' => ['required', 'integer', 'between:0,100'],
            'lines.*.vat_rate' => ['required', Rule::in([0, 5, 20])],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'lines.required' => 'Add at least one line to the invoice.',
            'lines.*.quantity.regex' => 'The quantity can be at most 99999, with up to 3 decimals (e.g. 2.5).',
            'lines.*.quantity.not_regex' => 'The quantity can\'t be zero.',
            'lines.*.unit_price.regex' => 'Enter the unit price without thousands separators, with up to 2 decimals (e.g. 1250.90).',
            'lines.*.vat_rate.in' => 'The VAT rate can be 0%, 5% or 20%.',
        ];
    }

    public function invoiceData(): array
    {
        return $this->safe()->only(['type', 'contact_id', 'issue_date', 'due_date', 'notes']);
    }

    /** The lines, with prices converted to cents */
    public function lines(): array
    {
        return array_map(fn (array $line) => [
            'description' => $line['description'],
            'quantity' => $line['quantity'],
            'unit_price' => Money::parse($line['unit_price']),
            'discount_rate' => (int) $line['discount_rate'],
            'vat_rate' => (int) $line['vat_rate'],
        ], array_values($this->validated('lines')));
    }
}
