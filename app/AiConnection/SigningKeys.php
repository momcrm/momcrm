<?php

declare(strict_types=1);

namespace App\AiConnection;

use App\Shared\Table;
use App\Shared\Types;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * The pair of keys that signs what AI apps connect with. Passport looks for
 * them in files, which a container loses whenever it is replaced, and every
 * connected app with them. So MomCRM makes a pair the first time one is
 * needed and keeps it in the database, encrypted with the app key. Nobody has
 * to set anything up. PASSPORT_PRIVATE_KEY and PASSPORT_PUBLIC_KEY are used
 * instead when they are set.
 */
final class SigningKeys
{
    private const string ID = 'current';

    private const int BITS = 2048;

    /**
     * Hands the keys to Passport. Runs each time Passport is about to sign or
     * check something, and does nothing once it has them.
     */
    public static function load(): void
    {
        if (filled(Config::get('passport.private_key')) || filled(Config::get('passport.public_key'))) {
            return;
        }

        $keys = self::stored() ?? self::make();

        Config::set('passport.private_key', $keys['private']);
        Config::set('passport.public_key', $keys['public']);
    }

    /**
     * The stored pair, or null when there is none that the app key opens: a
     * new app key makes the old pair unreadable, and every app has to be
     * connected again.
     *
     * @return array{private: string, public: string}|null
     */
    private static function stored(): ?array
    {
        $row = DB::table(Table::OauthKeys->value)->where('id', self::ID)->first();

        if ($row === null) {
            return null;
        }

        try {
            return ['private' => Crypt::decryptString(Types::string($row->private_key)), 'public' => Types::string($row->public_key)];
        } catch (DecryptException) {
            DB::table(Table::OauthKeys->value)
                ->where('id', self::ID)
                ->where('private_key', $row->private_key)
                ->delete();

            return null;
        }
    }

    /**
     * Two requests can get here at once. Only the first pair is kept, and
     * both go on with that one.
     *
     * @return array{private: string, public: string}
     */
    private static function make(): array
    {
        $key = openssl_pkey_new(['private_key_bits' => self::BITS, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $details = $key === false ? false : openssl_pkey_get_details($key);
        $private = '';

        if ($key === false || $details === false || ! openssl_pkey_export($key, $private)) {
            throw new RuntimeException('OpenSSL could not make the keys that AI apps connect with.');
        }

        DB::table(Table::OauthKeys->value)->insertOrIgnore([
            'id' => self::ID,
            'private_key' => Crypt::encryptString(Types::string($private)),
            'public_key' => Types::string($details['key']),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return self::stored() ?? throw new RuntimeException('The keys that AI apps connect with could not be stored.');
    }
}
