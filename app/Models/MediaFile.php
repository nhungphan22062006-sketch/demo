<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaFile extends Model
{
    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'owner_id',
        'disk',
        'path',
        'original_name',
        'mime_type',
        'size',
        'collection',
        'mediable_type',
        'mediable_id',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }
}
