<?php

namespace App\Http\Requests\ShortLink;

use Illuminate\Validation\Rule;

class UpdateShortLinkRequest extends StoreShortLinkRequest
{
    /** @return array<string, mixed> */
    public function rules(): array
    {
        $link = $this->route('shortLink');

        return [
            'destination_url' => ['sometimes', 'required', 'string', 'max:2048', 'url:http,https'],
            'slug' => ['sometimes', 'required', 'string', 'regex:/^[a-z0-9-]{1,64}$/', Rule::unique('short_links', 'slug')->ignore($link?->id)],
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'expires_at' => ['sometimes', 'nullable', 'date'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
