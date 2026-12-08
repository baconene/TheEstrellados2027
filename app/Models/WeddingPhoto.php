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

    // Temporary photographs from Pexels; hosts can replace or remove each slot.
    public const SAMPLE_IDS = [
        'groom' => 11813853,
        'bride' => 11813958,
        'collage' => 14562189,
        'memory_1' => 15467664,
        'memory_2' => 7119193,
        'memory_3' => 27039585,
        'gallery_1' => 15548645,
        'gallery_2' => 31965857,
        'gallery_3' => 8845902,
        'gallery_4' => 11379012,
        'closing' => 27731410,
    ];

    public static function sampleUrl(string $slot): string
    {
        $id = static::SAMPLE_IDS[$slot];

        return "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&w=1000";
    }

    public static function forDisplay(): array
    {
        return static::query()->whereIn('slot', array_keys(static::SLOTS))
            ->get(['slot', 'caption', 'mime', 'updated_at'])->keyBy('slot')
            ->map(fn ($photo) => [
                'url' => $photo->mime === 'sample-artwork' ? static::sampleUrl($photo->slot) : route('wedding.artwork', ['slot' => $photo->slot, 'v' => $photo->updated_at?->timestamp]),
                'caption' => $photo->caption,
                'is_sample' => $photo->mime === 'sample-artwork',
            ])->all();
    }
}
