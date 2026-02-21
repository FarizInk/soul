<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class TaggableRelation extends Pivot
{
    public $incrementing = true;

    protected $table = 'taggable_relations';

    // Only use created_at, not updated_at
    const UPDATED_AT = null;

    protected $fillable = [
        'tag_id',
        'related_type',
        'related_id',
        'created_at',
    ];

    public function tag()
    {
        return $this->belongsTo(Tag::class, 'tag_id');
    }

    public function related()
    {
        return $this->morphTo();
    }
}
