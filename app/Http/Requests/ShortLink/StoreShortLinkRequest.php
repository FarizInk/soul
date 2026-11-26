<?php

namespace App\Http\Requests\ShortLink;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShortLinkRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route middleware restricts to the admin owner
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('slug'))) {
            $slug = strtolower(trim($this->input('slug')));
            $this->merge(['slug' => $slug === '' ? null : $slug]);
        }
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'destination_url' => ['required', 'string', 'max:2048', 'url:http,https'],
            'slug' => ['nullable', 'string', 'regex:/^[a-z0-9-]{1,64}$/', Rule::unique('short_links', 'slug')],
            'title' => ['nullable', 'string', 'max:255'],
            'expires_at' => ['nullable', 'date', 'after:now'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
