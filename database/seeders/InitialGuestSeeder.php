<?php

namespace Database\Seeders;

use App\Models\Invitation;
use App\Support\InvitationImportKey;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class InitialGuestSeeder extends Seeder
{
    public function run(): void
    {
        $this->import($this->names());
    }

    public function names(): array
    {
        $batch = json_decode(file_get_contents(__DIR__.'/initial-guests.sealed.json'), true, flags: JSON_THROW_ON_ERROR);
        $pair = InvitationImportKey::pair();
        $recipient = hash('sha256', sodium_crypto_box_publickey($pair));
        if (! hash_equals($batch['recipient'], $recipient)) {
            if (app()->environment('local', 'testing')) {
                return [];
            }
            throw new RuntimeException('The guest batch was encrypted for a different application key.');
        }

        $clear = sodium_crypto_box_seal_open(base64_decode($batch['ciphertext'], true), $pair);
        if ($clear === false) {
            throw new RuntimeException('Unable to open the sealed guest batch.');
        }
        $names = json_decode($clear, true, flags: JSON_THROW_ON_ERROR);
        if (count($names) !== 49) {
            throw new RuntimeException('Unexpected initial guest count.');
        }
        return $names;
    }

    public static function nameKey(string $name): string
    {
        return (string) Str::of($name)->squish()
            ->replaceMatches('/^(mr|mrs|ms)\.?\s+/iu', '')->lower();
    }

    public function import(array $names): void
    {
        DB::transaction(function () use ($names) {
            $existing = Invitation::orderBy('id')->lockForUpdate()->pluck('invited_name')
                ->mapWithKeys(fn ($name) => [self::nameKey($name) => true])->all();
            foreach ($names as $name) {
                $id = self::nameKey($name);
                if (! isset($existing[$id])) {
                    Invitation::create(['invited_name' => $name, 'token' => Str::random(48)]);
                    $existing[$id] = true;
                }
            }
        }, 3);
    }
}
