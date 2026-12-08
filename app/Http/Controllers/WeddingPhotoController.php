<?php

namespace App\Http\Controllers;

use App\Models\WeddingPhoto;
use Illuminate\Http\Request;

class WeddingPhotoController extends Controller
{
    public function show(string $slot)
    {
        abort_unless(array_key_exists($slot, WeddingPhoto::SLOTS), 404);
        $photo = WeddingPhoto::findOrFail($slot);
        if ($photo->mime === 'sample-artwork') {
            return response()->file(public_path('wedding-samples/'.$slot.'.svg'), [
                'Content-Type' => 'image/svg+xml',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Content-Security-Policy' => "default-src 'none'; sandbox",
            ]);
        }
        abort_unless(in_array($photo->mime, ['image/jpeg', 'image/png', 'image/webp'], true), 404);
        $bytes = base64_decode($photo->photo, true);
        abort_if($bytes === false, 404);

        return response($bytes, 200, [
            'Content-Type' => $photo->mime,
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function save(Request $request, string $slot)
    {
        abort_unless(array_key_exists($slot, WeddingPhoto::SLOTS), 404);
        $data = $request->validate([
            'photo' => ['required_without:remove', 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096', 'dimensions:max_width=4000,max_height=4000'],
            'caption' => ['nullable', 'string', 'max:200'],
            'remove' => ['nullable', 'boolean'],
        ]);
        if ($request->boolean('remove')) {
            WeddingPhoto::whereKey($slot)->delete();
        } else {
            $file = $request->file('photo');
            abort_unless($file && in_array($file->getMimeType(), ['image/jpeg', 'image/png', 'image/webp'], true), 422);
            // Re-encode to strip embedded metadata (including GPS), retaining transparency.
            $image = @imagecreatefromstring($file->get());
            abort_unless($image !== false, 422);
            imagealphablending($image, false);
            imagesavealpha($image, true);
            $width = imagesx($image);
            $height = imagesy($image);
            $scale = min(1, 1800 / max($width, $height));
            if ($scale < 1) {
                $resized = imagescale($image, max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));
                abort_unless($resized !== false, 422);
                $image = $resized;
                imagealphablending($image, false);
                imagesavealpha($image, true);
            }
            ob_start();
            $encoded = imagewebp($image, null, 88);
            $bytes = ob_get_clean();
            abort_unless($encoded && is_string($bytes) && strlen($bytes) > 0, 422);
            WeddingPhoto::updateOrCreate(['slot' => $slot], [
                'photo' => base64_encode($bytes),
                'mime' => 'image/webp',
                'caption' => $data['caption'] ?? null,
            ]);
        }

        return redirect()->route('wedding.settings')->with('status', WeddingPhoto::SLOTS[$slot].' updated.');
    }
}
