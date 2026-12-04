<?php

namespace App\Models;

use Database\Factories\NoteFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @use HasFactory<NoteFactory> */
class Note extends Model
{
    use HasFactory, HasUuids, SoftDeletes;

    protected $keyType = 'string';

    public $incrementing = false;

    protected $fillable = [
        'id',
        'name',
        'link',
        'link_summarize',
        'link_summarize_failures',
        'description',
        'is_public',
        'is_favorite',
        'is_pinned',
    ];

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(
            Tag::class,
            'taggable_relations',
            'related_id',
            'tag_id'
        );
    }

    public function files(): HasMany
    {
        return $this->hasMany(File::class, 'related_id')->where('related_type', 'note');
    }

    protected function casts(): array
    {
        return [
            'is_public' => 'boolean',
            'is_favorite' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }
}
