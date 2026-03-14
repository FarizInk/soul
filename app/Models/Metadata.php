<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Metadata extends Model
{
    protected $fillable = [
        'name',
        'data',
    ];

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
