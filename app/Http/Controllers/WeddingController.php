<?php

namespace App\Http\Controllers;

use App\Models\Invitation;
use App\Models\WeddingSetting;
use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class WeddingController extends Controller
{
    private function page(string $screen, array $data = [])
    {
        $data['wedding'] = WeddingSetting::detailsForDisplay();

        return response()->view('wedding', compact('screen', 'data'))
            ->header('Cache-Control', 'private, no-store')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function home()
    {
        return $this->page('home');
    }

    public function settings()
    {
        return $this->page('settings');
    }

    public function saveSettings(Request $request)
    {
        $rules = [];
        foreach (WeddingSetting::DEFAULTS as $key => $default) {
            $rules[$key] = ['nullable', 'string', 'max:255'];
        }
        foreach (['wedding_date', 'rsvp_deadline'] as $key) {
            $rules[$key] = ['nullable', 'date_format:Y-m-d'];
        }
        foreach (['ceremony_time', 'reception_time'] as $key) {
            $rules[$key] = ['nullable', 'date_format:H:i'];
        }
        $rules['contact_email'] = ['nullable', 'email', 'max:254'];
        $rules['schedule'] = $rules['guest_notes'] = ['nullable', 'string', 'max:3000'];
        foreach (['story_groom', 'story_bride', 'story_beginning', 'story_journey', 'story_forever', 'invitation_message'] as $key) {
            $rules[$key] = ['nullable', 'string', 'max:1500'];
        }
        $rules['photo'] = ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'];
        $rules['remove_photo'] = ['nullable', 'boolean'];
        $validated = $request->validate($rules);

        $settings = WeddingSetting::find(1) ?? new WeddingSetting;
        $settings->id = 1;
        $settings->details = array_replace(
            WeddingSetting::DEFAULTS,
            $settings->details ?? [],
            array_intersect_key($validated, WeddingSetting::DEFAULTS)
        );
        if ($request->hasFile('photo')) {
            $file = $request->file('photo');
            $settings->photo = base64_encode($file->get());
            $settings->photo_mime = $file->getMimeType();
        } elseif ($request->boolean('remove_photo')) {
            $settings->photo = $settings->photo_mime = null;
        }
        $settings->save();

        return redirect()->route('wedding.settings')->with('status', 'Wedding details saved.');
    }

    public function photo()
    {
        $settings = WeddingSetting::find(1);
        abort_unless($settings?->photo && in_array($settings->photo_mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);

        return response(base64_decode($settings->photo), 200, [
            'Content-Type' => $settings->photo_mime,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function invitation(Invitation $invitation)
    {
        return $this->page('invitation', [
            'name' => $invitation->invited_name,
            'confirmed' => $invitation->confirmed_at !== null,
        ]);
    }

    public function confirm(Request $request, Invitation $invitation)
    {
        $details = $request->validate([
            'confirmation' => ['required', 'string', 'in:CONFIRMED'],
            'email' => ['nullable', 'email', 'max:254'],
        ]);
        Invitation::whereKey($invitation->id)->whereNull('confirmed_at')
            ->update(['guest_name' => $invitation->invited_name, 'email' => $details['email'] ?? null, 'confirmed_at' => now()]);

        return back()->with('status', 'Your attendance is confirmed.');
    }

    public function loginForm()
    {
        return $this->page('login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        if (! Auth::attempt($credentials)) {
            throw ValidationException::withMessages(['email' => 'Please check your email and password.']);
        }
        $request->session()->regenerate();

        return redirect()->route('dashboard');
    }

    private function guestList(?string $status)
    {
        $query = Invitation::query();
        if ($status === 'confirmed') {
            $query->whereNotNull('confirmed_at');
        } elseif ($status === 'pending') {
            $query->whereNull('confirmed_at');
        }

        return $query->orderBy('invited_name')->orderBy('id');
    }

    public function printGuests(Request $request)
    {
        $guests = $this->guestList($request->string('status')->toString())->get(['id', 'invited_name']);

        return response()->view('print-guests', compact('guests'))
            ->header('Cache-Control', 'private, no-store');
    }

    public function dashboard(Request $request)
    {
        $status = $request->string('status')->toString();
        $rows = $this->guestList($status)->paginate(25)->withQueryString();
        $rows->through(fn (Invitation $guest) => [
            'id' => $guest->id, 'name' => $guest->invited_name, 'guestName' => $guest->guest_name,
            'email' => $guest->email, 'confirmed' => $guest->confirmed_at !== null,
            'url' => route('invitation', $guest->token), 'qr' => route('qr', $guest),
        ]);

        return $this->page('dashboard', [
            'guests' => $rows, 'filter' => $status, 'total' => Invitation::count(),
            'confirmed' => Invitation::whereNotNull('confirmed_at')->count(),
        ]);
    }

    public function add(Request $request)
    {
        $data = $request->validate(['invited_name' => 'required|string|max:150']);
        Invitation::create([...$data, 'token' => Str::random(48)]);

        return redirect()->route('dashboard')->with('status', 'Invitation created for '.$data['invited_name'].'.');
    }

    public function qr(Invitation $invitation)
    {
        $writer = new Writer(new GDLibRenderer(480));
        return response($writer->writeString(route('invitation', $invitation->token)), 200, [
            'Content-Type' => 'image/png', 'Cache-Control' => 'private, no-store',
            'Content-Disposition' => 'inline; filename="invitation-'.$invitation->id.'.png"',
        ]);
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
