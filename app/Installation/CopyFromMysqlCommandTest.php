<?php

declare(strict_types=1);

use App\User\UserEloquentModel;

use function Pest\Laravel\artisan;
use function Pest\Laravel\assertModelExists;

it('refuses a database to copy that is not MySQL', function (): void {
    $user = UserEloquentModel::factory()->create();

    artisan('momcrm:copy-from-mysql', ['source' => 'postgres://postgres@127.0.0.1:5432/momcrm', '--replace' => true])
        ->expectsOutputToContain('The database to copy has to be a MySQL one')
        ->assertFailed();

    assertModelExists($user);
});

it('changes nothing when the MySQL database cannot be reached', function (): void {
    $user = UserEloquentModel::factory()->create();

    // Nothing listens on port 1.
    artisan('momcrm:copy-from-mysql', ['source' => 'mysql://root@127.0.0.1:1/momcrm', '--replace' => true])
        ->expectsOutputToContain('Could not connect to the MySQL database.')
        ->assertFailed();

    assertModelExists($user);
});

it('copies nothing into a PostgreSQL database that already holds an install when told to copy only into an empty one', function (): void {
    $user = UserEloquentModel::factory()->create();

    // Nothing listens on port 1: after the move, MySQL may be gone.
    artisan('momcrm:copy-from-mysql', ['source' => 'mysql://root@127.0.0.1:1/momcrm', '--if-empty' => true])
        ->expectsOutputToContain('The PostgreSQL database already holds an install, so nothing was copied.')
        ->assertSuccessful();

    assertModelExists($user);
});
