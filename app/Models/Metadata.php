<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Metadata extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'name',
        'data',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->id)) {
                $model->id = Str::uuid();
            }
        });
    }

    protected function casts(): array
    {
        return [
            'data' => 'array',
        ];
    }

    public function files()
    {
        return $this->hasMany(File::class, 'related_id');
    }

    /**
     * Create or update metadata by name.
     */
    public static function createOrUpdate(string $name, array $data): self
    {
        $metadata = self::where('name', $name)->first();

        if ($metadata) {
            $metadata->update(['data' => $data]);

            return $metadata->fresh();
        }

        return self::create([
            'name' => $name,
            'data' => $data,
        ]);
    }
}
