<?php

namespace App\Models;

use Database\Factories\ShortLinkFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShortLink extends Model
{
    /** @use HasFactory<ShortLinkFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'slug',
        'destination_url',
        'title',
        'is_active',
        'expires_at',
    ];

    protected $attributes = [
        'is_active' => true,
        'clicks_count' => 0,
    ];

    protected $appends = ['short_url'];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'expires_at' => 'datetime',
            'last_clicked_at' => 'datetime',
            'clicks_count' => 'integer',
        ];
    }

    /** @return HasMany<ShortLinkClick, $this> */
    public function clicks(): HasMany
    {
        return $this->hasMany(ShortLinkClick::class);
    }

    public function getShortUrlAttribute(): string
    {
        return rtrim((string) config('shortlinks.base_url'), '/').'/'.$this->slug;
    }

    public function isLive(): bool
    {
        return $this->is_active && ($this->expires_at === null || $this->expires_at->isFuture());
    }

    /** @param  Builder<ShortLink>  $query */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);

        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            $like = '%'.$term.'%';
            $q->where('slug', 'like', $like)
                ->orWhere('title', 'like', $like)
                ->orWhere('destination_url', 'like', $like);
        });
    }
}
