<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShortLinkClick extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'clicked_at',
        'referrer_host',
        'referrer_url',
        'country',
        'device_type',
        'browser',
        'os',
        'is_bot',
        'visitor_hash',
        'query_string',
    ];

    protected function casts(): array
    {
        return [
            'clicked_at' => 'datetime',
            'is_bot' => 'boolean',
        ];
    }

    /** @return BelongsTo<ShortLink, $this> */
    public function shortLink(): BelongsTo
    {
        return $this->belongsTo(ShortLink::class);
    }
}
