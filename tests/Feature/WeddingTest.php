<?php

namespace Tests\Feature;

use App\Models\Invitation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        $this->from($url)->post($url, [])->assertSessionHasErrors(['guest_name', 'email']);
        $this->from($url)->post($url, ['guest_name' => 'Alex Lee', 'email' => 'alex@example.org'])->assertRedirect($url);
        $this->from($url)->post($url, ['guest_name' => 'Another', 'email' => 'other@example.org'])->assertRedirect($url);
        $this->assertSame('Alex Lee', $guest->fresh()->guest_name);
        $this->assertNotNull($guest->fresh()->confirmed_at);
        $this->get($url)->assertViewHas('data', fn ($data) => $data['confirmed'] && ! isset($data['email']));
        $this->actingAs($host)->get('/hosts?status=pending')->assertViewHas('data', fn ($data) => $data['guests']->total() === 0);
        $this->get('/hosts?status=confirmed')->assertViewHas('data', fn ($data) => $data['guests']->total() === 1);
    }

    public function test_host_controls_are_private_and_invalid_invitations_fail(): void
    {
        $this->get('/hosts')->assertRedirect('/hosts/login');
        $this->post('/hosts/guests', ['invited_name' => 'Alex'])->assertRedirect('/hosts/login');
        $this->get('/hosts/guests/1/qr')->assertRedirect('/hosts/login');
        $this->get('/rsvp/unknown')->assertNotFound();
        $this->assertDatabaseCount('invitations', 0);
    }
}
