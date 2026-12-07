<?php

use Database\Seeders\InitialGuestSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration {
    public function up(): void
    {
        app(InitialGuestSeeder::class)->run();
    }

    public function down(): void
    {
        // Hosts may already have shared these invitations or received confirmations.
    }
};
