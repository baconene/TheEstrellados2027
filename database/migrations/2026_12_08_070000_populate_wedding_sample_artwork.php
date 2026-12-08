<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $slots = ['bride', 'groom', 'collage', 'memory_1', 'memory_2', 'memory_3', 'gallery_1', 'gallery_2', 'gallery_3', 'gallery_4', 'closing'];
        foreach ($slots as $slot) {
            if ($slot === 'collage' && DB::table('wedding_settings')->whereNotNull('photo_mime')->exists()) {
                continue;
            }
            DB::table('wedding_photos')->insertOrIgnore([
                'slot' => $slot,
                'photo' => '',
                'mime' => 'sample-artwork',
                'caption' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('wedding_photos')->where('mime', 'sample-artwork')->delete();
    }
};
