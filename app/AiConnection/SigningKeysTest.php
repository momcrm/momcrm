<?php

declare(strict_types=1);

use App\AiConnection\SigningKeys;
use App\Shared\Table;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * What a new container starts with: no keys yet, and the same database.
 */
function forgetSigningKeys(): void
{
    Config::set(['passport.private_key' => null, 'passport.public_key' => null]);
}

it('makes a pair the first time, keeps it encrypted, and finds the same one in a new container', function (): void {
    forgetSigningKeys();
    SigningKeys::load();
    $private = Config::string('passport.private_key');
    $public = Config::string('passport.public_key');

    forgetSigningKeys();
    SigningKeys::load();

    expect($private)->toContain('PRIVATE KEY')
        ->and($public)->toContain('PUBLIC KEY')
        ->and(Config::string('passport.private_key'))->toBe($private)
        ->and(Config::string('passport.public_key'))->toBe($public)
        ->and(DB::table(Table::OauthKeys->value)->sole()->private_key)->not->toContain('PRIVATE KEY');
});

it('makes a new pair when the app key has changed', function (): void {
    forgetSigningKeys();
    SigningKeys::load();
    $old = Config::string('passport.private_key');

    Crypt::swap(new Encrypter(random_bytes(32), Config::string('app.cipher')));
    forgetSigningKeys();
    SigningKeys::load();

    expect(Config::string('passport.private_key'))->not->toBe($old)
        ->and(DB::table(Table::OauthKeys->value)->count())->toBe(1);
});

it('uses the keys from the environment when they are set', function (): void {
    Config::set(['passport.private_key' => 'mine', 'passport.public_key' => 'mine too']);

    SigningKeys::load();

    expect(Config::string('passport.private_key'))->toBe('mine')
        ->and(DB::table(Table::OauthKeys->value)->count())->toBe(0);
});
