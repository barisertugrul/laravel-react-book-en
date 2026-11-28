<?php

namespace App\Http\Requests;

use App\Enums\CardTheme;
use App\Models\Card;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CardRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Authorization happens in the controller, through the policy.
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        /** @var Card|null $card */
        $card = $this->route('card');

        return [
            'full_name' => ['required', 'string', 'max:80'],
            'slug' => [
                'nullable', 'string', 'min:3', 'max:60', 'lowercase', 'alpha_dash:ascii',
                Rule::notIn(Card::RESERVED_SLUGS),
                Rule::unique('cards', 'slug')->ignore($card),
                // Another card's old address can't be taken either: that card's printed QR codes redirect here
                Rule::unique('card_slug_histories', 'slug')->where(fn ($q) => $q->where('card_id', '!=', $card?->id ?? 0)),
            ],
            'title' => ['nullable', 'string', 'max:80'],
            'company' => ['nullable', 'string', 'max:80'],
            'bio' => ['nullable', 'string', 'max:300'],
            'phone' => ['nullable', 'string', 'max:30', 'regex:/^[0-9 +()\-]+$/'],
            'email' => ['nullable', 'email', 'max:120'],
            'website' => ['nullable', 'url', 'max:255'],
            'address' => ['nullable', 'string', 'max:160'],
            // Users can only pick the themes their plan includes.
            'theme' => ['required', Rule::enum(CardTheme::class)->only($this->user()->plan->themes())],
            'is_published' => ['boolean'],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:1024'],
            'remove_avatar' => ['boolean'],
            'links' => ['array', 'max:8'],
            'links.*.label' => ['required', 'string', 'max:30'],
            'links.*.url' => ['required', 'url', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'links.*.label' => 'link name',
            'links.*.url' => 'link URL',
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'slug.alpha_dash' => 'The address may only contain lowercase letters, numbers and dashes.',
            'slug.not_in' => 'This address is reserved by the system. Please choose another one.',
            'slug.unique' => 'This address is taken, or another card has used it before.',
            'theme.enum' => 'The theme you picked is not included in your plan.',
            'phone.regex' => 'The phone number may only contain digits, spaces, +, ( ) and -.',
        ];
    }

    /** The fields written to the cards table. */
    public function cardData(): array
    {
        $data = $this->safe()->except(['avatar', 'remove_avatar', 'links']);

        if (blank($data['slug'] ?? null)) {
            $data['slug'] = Card::uniqueSlug($data['full_name'], $this->route('card')?->id);
        }

        return $data;
    }

    /** @return list<array{label: string, url: string, sort_order: int}> */
    public function links(): array
    {
        return collect($this->validated('links', []))
            ->values()
            ->map(fn (array $link, int $i) => [...$link, 'sort_order' => $i])
            ->all();
    }
}
