<?php

namespace Tests\Feature;

use App\Models\Invitation;
use Database\Seeders\InitialGuestSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InitialGuestSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_import_preserves_existing_responses_and_is_repeatable(): void
    {
        $existing = Invitation::create(['invited_name' => 'Sample Guest', 'token' => 'existing-token']);
        $existing->forceFill(['confirmed_at' => now(), 'email' => 'test@example.org'])->save();
        $names = ['Mr. Sample Guest', 'Ms. Another Guest'];
        $seeder = new InitialGuestSeeder();
        $seeder->import($names);
        $new = Invitation::where('invited_name', 'Ms. Another Guest')->sole();
        $seeder->import($names);

        $this->assertDatabaseCount('invitations', 2);
        $this->assertSame($new->token, $new->fresh()->token);
        $this->assertNull($new->confirmed_at);
        $this->assertSame('existing-token', $existing->fresh()->token);
        $this->assertNotNull($existing->fresh()->confirmed_at);
        $this->assertSame('test@example.org', $existing->fresh()->email);
    }
}
