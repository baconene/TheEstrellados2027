<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeddingPhoto extends Model
{
    protected $primaryKey = 'slot';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['slot', 'photo', 'mime', 'caption'];

    public const SLOTS = [
        'bride' => 'Bride portrait / transparent cutout',
        'groom' => 'Groom portrait / transparent cutout',
        'collage' => 'Main couple collage',
        'memory_1' => 'Memory 1',
        'memory_2' => 'Memory 2',
        'memory_3' => 'Memory 3',
        'gallery_1' => 'Gallery photo 1',
        'gallery_2' => 'Gallery photo 2',
        'gallery_3' => 'Gallery photo 3',
        'gallery_4' => 'Gallery photo 4',
        'closing' => 'Closing photograph',
    ];

    public static function forDisplay(): array
    {
        return static::query()->whereIn('slot', array_keys(static::SLOTS))
            ->get(['slot', 'caption', 'mime', 'updated_at'])->keyBy('slot')
            ->map(fn ($photo) => [
                'url' => route('wedding.artwork', ['slot' => $photo->slot, 'v' => $photo->updated_at?->timestamp]),
                'caption' => $photo->caption,
                'is_sample' => $photo->mime === 'sample-artwork',
            ])->all();
    }
}
