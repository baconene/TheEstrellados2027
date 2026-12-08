<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WeddingSetting extends Model
{
    protected $fillable = ['details', 'photo', 'photo_mime'];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }

    public const DEFAULTS = [
        'wedding_date' => '2027-01-16',
        'ceremony_time' => '09:00',
        'ceremony_venue' => null,
        'ceremony_address' => null,
        'reception_time' => null,
        'reception_venue' => null,
        'reception_address' => null,
        'motif' => 'White',
        'dress_code' => null,
        'rsvp_deadline' => null,
        'contact_name' => null,
        'contact_phone' => null,
        'contact_email' => null,
        'schedule' => null,
        'guest_notes' => null,
        'story_groom' => null,
        'story_bride' => null,
        'story_beginning' => null,
        'story_journey' => null,
        'story_forever' => null,
        'invitation_message' => null,
    ];

    public static function detailsForDisplay(): array
    {
        $settings = static::query()->select('details', 'photo_mime')->find(1);

        return [
            ...static::DEFAULTS,
            ...array_intersect_key($settings?->details ?? [], static::DEFAULTS),
            'artwork' => WeddingPhoto::forDisplay(),
            'photo_slots' => WeddingPhoto::SLOTS,
            'photo_url' => $settings?->photo_mime ? route('wedding.photo') : null,
        ];
    }
}
