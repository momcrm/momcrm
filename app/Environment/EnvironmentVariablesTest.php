<?php

declare(strict_types=1);

use App\Environment\EnvironmentVariables;

it('counts the address of a database, Redis or a mail server as a secret, as it carries the password', function (string $key, bool $isSecret): void {
    expect(EnvironmentVariables::isSecret($key))->toBe($isSecret);
})->with([
    ['DB_URL', true],
    ['DATABASE_URL', true],
    ['REDIS_URL', true],
    ['MAIL_URL', true],
    ['MAILER_URL', true],
    ['COPY_FROM', true],
    ['DB_PASSWORD', true],
    ['APP_URL', false],
    ['ASSET_URL', false],
    ['DB_HOST', false],
]);
