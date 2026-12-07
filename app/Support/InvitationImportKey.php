<?php

namespace App\Support;

use Illuminate\Support\Facades\Crypt;

final class InvitationImportKey
{
    public static function pair(): string
    {
        $seed = hash_hkdf('sha256', Crypt::getKey(), SODIUM_CRYPTO_BOX_SEEDBYTES, 'wedding/initial-guest-import/v1');

        return sodium_crypto_box_seed_keypair($seed);
    }
}
