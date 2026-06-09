<?php

namespace App\Models;

use Database\Factories\TagFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @use HasFactory<TagFactory> */
class Tag extends Model
{
    use HasFactory, SoftDeletes;

    protected $primaryKey = 'id';

    protected $keyType = 'string';

    public $incrementing = false;

    /**
     * Get the route key for the model.
     */
    public function getRouteKeyName(): string
    {
        return 'tag';
    }

    protected $fillable = [
        'id',
        'tag',
        'name',
        'color',
    ];

    public function taggableRelations()
    {
        return $this->hasMany(TaggableRelation::class, 'tag_id');
    }

    public function notes(): BelongsToMany
    {
        return $this->belongsToMany(
            Note::class,
            'taggable_relations',
            'tag_id',
            'related_id'
        )->where('taggable_relations.related_type', 'note');
    }

    public function transactions(): BelongsToMany
    {
        return $this->belongsToMany(
            Transaction::class,
            'taggable_relations',
            'tag_id',
            'related_id'
        )->where('taggable_relations.related_type', 'transaction');
    }

    public function events(): BelongsToMany
    {
        return $this->belongsToMany(
            Event::class,
            'taggable_relations',
            'tag_id',
            'related_id'
        )->where('taggable_relations.related_type', 'event');
    }
}
