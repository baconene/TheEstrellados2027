<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

class WeddingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guest_can_confirm_a_personal_invitation_only_once(): void
    {
        $host = User::factory()->create();
        $this->actingAs($host)->post('/hosts/guests', ['invited_name' => 'Alex'])->assertRedirect('/hosts');
        $guest = Invitation::sole();
        $this->get("/hosts/guests/{$guest->id}/qr")->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->post('/hosts/logout')->assertRedirect('/');
        $url = '/rsvp/'.$guest->token;
        $this->get($url)->assertOk()->assertViewHas('data', fn ($data) => ! $data['confirmed']);
        $this->from($url)->post($url, [])->assertSessionHasErrors(['confirmation']);
        $this->from($url)->post($url, ['confirmation' => 'maybe'])->assertSessionHasErrors(['confirmation']);
        $this->from($url)->post($url, ['confirmation' => 'CONFIRMED', 'email' => 'invalid'])->assertSessionHasErrors(['email']);
        $this->assertNull($guest->fresh()->confirmed_at);
        $this->from($url)->post($url, ['confirmation' => 'CONFIRMED'])->assertRedirect($url);
        $this->from($url)->post($url, ['confirmation' => 'CONFIRMED', 'email' => 'other@example.org'])->assertRedirect($url);
        $this->assertNull($guest->fresh()->email);
        $this->assertSame('Alex', $guest->fresh()->guest_name);
        $this->assertNotNull($guest->fresh()->confirmed_at);
        $this->get($url)->assertViewHas('data', fn ($data) => $data['confirmed'] && ! isset($data['email']));
        $this->actingAs($host)->get('/hosts?status=pending')->assertViewHas('data', fn ($data) => $data['guests']->total() === 0);
        $this->get('/hosts?status=confirmed')->assertViewHas('data', fn ($data) => $data['guests']->total() === 1);
    }

    public function test_hosts_can_print_every_matching_invitation_across_pages(): void
    {
        $this->actingAs(User::factory()->create());
        for ($i = 1; $i <= 26; $i++) {
            Invitation::create(['invited_name' => "Guest $i", 'token' => "guest-$i"]);
        }
        $confirmed = Invitation::create(['invited_name' => 'Replied', 'token' => 'replied']);
        $this->post('/rsvp/replied', ['confirmation' => 'CONFIRMED', 'email' => 'guest@example.org']);
        $this->assertSame('guest@example.org', $confirmed->fresh()->email);
        $this->get('/hosts/guests/print')->assertOk()->assertViewHas('guests', fn ($guests) => $guests->count() === 27);
        $this->get('/hosts/guests/print?status=pending')->assertOk()->assertSee('Guest 26')->assertDontSee('Replied')
            ->assertViewHas('guests', fn ($guests) => $guests->count() === 26);
        $this->get('/hosts/guests/print?status=confirmed')->assertSee('Replied')->assertSee(route('qr', $confirmed))->assertDontSee('Guest 26');
    }

    public function test_wedding_settings_are_editable_and_public_details_are_shared(): void
    {
        $this->get('/')->assertViewHas('data', fn ($data) =>
            $data['wedding']['wedding_date'] === '2027-01-16'
            && $data['wedding']['ceremony_time'] === '09:00'
            && $data['wedding']['motif'] === 'White'
            && $data['wedding']['ceremony_venue'] === null);
        $this->get('/hosts/settings')->assertRedirect('/hosts/login');
        $this->post('/hosts/settings', ['motif' => 'Blue'])->assertRedirect('/hosts/login');
        $this->actingAs(User::factory()->create());
        $this->get('/hosts/settings')->assertOk();
        $this->post('/hosts/settings', ['ceremony_time' => 'invalid'])->assertSessionHasErrors('ceremony_time');
        $this->post('/hosts/settings', [
            'wedding_date' => '2027-01-17', 'ceremony_time' => '10:30',
            'ceremony_venue' => 'Test venue', 'motif' => 'White',
            'photo' => UploadedFile::fake()->image('couple.jpg'),
        ])->assertRedirect('/hosts/settings');
        $this->post('/hosts/logout');
        $this->get('/')->assertViewHas('data', fn ($data) =>
            $data['wedding']['wedding_date'] === '2027-01-17'
            && $data['wedding']['ceremony_venue'] === 'Test venue'
            && $data['wedding']['photo_url'] === route('wedding.photo'));
        $this->get('/wedding-photo')->assertOk()->assertHeader('Content-Type', 'image/jpeg');
        $guest = Invitation::create(['invited_name' => 'Test guest', 'token' => 'settings-test']);
        $this->get('/rsvp/'.$guest->token)->assertViewHas('data', fn ($data) => $data['wedding']['ceremony_time'] === '10:30');
        $this->actingAs(User::factory()->create())->post('/hosts/settings', ['remove_photo' => '1'])->assertRedirect('/hosts/settings');
        $this->get('/wedding-photo')->assertNotFound();
    }

    public function test_invitation_artwork_is_host_managed_and_independent(): void
    {
        $this->post('/hosts/photos/bride', ['photo' => UploadedFile::fake()->image('bride.png')])->assertRedirect('/hosts/login');
        $this->get('/wedding-artwork/bride')->assertRedirect(\App\Models\WeddingPhoto::sampleUrl('bride'));
        $this->actingAs(User::factory()->create());
        $this->post('/hosts/photos/invalid', ['photo' => UploadedFile::fake()->image('photo.jpg')])->assertNotFound();
        $this->post('/hosts/photos/bride', ['photo' => UploadedFile::fake()->create('not-image.txt')])->assertSessionHasErrors('photo');
        $this->post('/hosts/photos/bride', ['photo' => UploadedFile::fake()->image('bride.png'), 'caption' => 'Bride portrait'])->assertRedirect('/hosts/settings');
        $this->post('/hosts/photos/groom', ['photo' => UploadedFile::fake()->image('groom.jpg')])->assertRedirect('/hosts/settings');
        $this->assertDatabaseCount('wedding_photos', 11);
        $this->get('/')->assertViewHas('data', fn ($data) => $data['wedding']['artwork']['bride']['caption'] === 'Bride portrait' && ! $data['wedding']['artwork']['bride']['is_sample']);
        $this->post('/hosts/photos/bride', ['photo' => UploadedFile::fake()->image('replacement.jpg'), 'caption' => 'Replacement'])->assertRedirect('/hosts/settings');
        $this->assertDatabaseCount('wedding_photos', 11);
        $this->post('/hosts/photos/bride', ['remove' => '1'])->assertRedirect('/hosts/settings');
        $this->post('/hosts/logout');
        $this->get('/wedding-artwork/bride')->assertNotFound();
        $this->get('/wedding-artwork/groom')->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->get('/')->assertViewHas('data', fn ($data) => !isset($data['wedding']['artwork']['bride']) && isset($data['wedding']['artwork']['groom']));
    }

    public function test_host_controls_are_private_and_invalid_invitations_fail(): void
    {
        $this->get('/hosts')->assertRedirect('/hosts/login');
        $this->post('/hosts/guests', ['invited_name' => 'Alex'])->assertRedirect('/hosts/login');
        $this->get('/hosts/guests/print')->assertRedirect('/hosts/login');
        $this->get('/hosts/guests/1/qr')->assertRedirect('/hosts/login');
        $this->get('/rsvp/unknown')->assertNotFound();
        $this->assertDatabaseCount('invitations', 0);
    }
}
