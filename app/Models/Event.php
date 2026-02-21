<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphToMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Event extends Model
{
    use SoftDeletes;

    public $incrementing = false;

    protected $fillable = [
        'title',
        'description',
        'date',
        'end_date',
        'every',
        'reminder_at',
        'reminder_type',
        'location',
        'is_all_day',
        'priority',
        'status',
        'color',
    ];

    protected $morphClass = Event::class;

    protected function casts(): array
    {
        return [
            'is_all_day' => 'boolean',
            'date' => 'datetime',
            'end_date' => 'datetime',
            'reminder_at' => 'datetime',
        ];
    }

    public function tags(): MorphToMany
    {
        return $this->morphToMany(
            Tag::class,
            'taggable_relations',
            'related_type',
            'related_id',
            'tag_id'
        );
    }

    public function files()
    {
        return $this->hasMany(File::class, 'related_id')->where('related_type', 'event');
    }
}
