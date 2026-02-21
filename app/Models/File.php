<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class File extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'original_name',
        'filename',
        'mime_type',
        'size',
        's3_key',
        's3_location',
        's3_bucket',
        's3_region',
        's3_etag',
        'related_type',
        'related_id',
        'upload_source',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'metadata' => 'array',
            'size' => 'integer',
        ];
    }

    protected $hidden = [
        's3_key',
        's3_location',
        's3_bucket',
        's3_region',
        's3_etag',
    ];

    public function related()
    {
        return $this->morphTo();
    }

    public function note()
    {
        return $this->belongsTo(Note::class, 'related_id')->where('related_type', 'note');
    }

    public function event()
    {
        return $this->belongsTo(Event::class, 'related_id')->where('related_type', 'event');
    }

    public function metadataRecord()
    {
        return $this->belongsTo(Metadata::class, 'related_id')->where('related_type', 'metadata');
    }
}
