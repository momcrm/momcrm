<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\AuditLog\AuditLogEloquentModel;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;

use function Pest\Laravel\artisan;

uses(RefreshDatabase::class);

it('prunes the audit log and activity models daily', function (): void {
    $prune = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'model:prune'));

    expect($prune)->not->toBeNull()
        ->and($prune->expression)->toBe('0 0 * * *')
        ->and($prune->command)->toContain(AuditLogEloquentModel::class)
        ->and($prune->command)->toContain(ActivityEloquentModel::class);
});

it('runs the scheduled prune without errors', function (): void {
    artisan('model:prune', [
        '--model' => [AuditLogEloquentModel::class, ActivityEloquentModel::class],
        '--pretend' => true,
    ])->assertSuccessful();
});

it('reminds assignees of tickets due tomorrow every morning', function (): void {
    $remind = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'tickets:remind-due'));

    expect($remind)->not->toBeNull()
        ->and($remind->expression)->toBe('0 7 * * *');
});

it('runs the due reminder without errors', function (): void {
    artisan('tickets:remind-due')->assertSuccessful();
});

it('reads connected mailboxes every five minutes, one run at a time', function (): void {
    $sync = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'mailboxes:sync'));

    expect($sync)->not->toBeNull()
        ->and($sync->expression)->toBe('*/5 * * * *')
        ->and($sync->withoutOverlapping)->toBeTrue();
});

it('queues the mailbox reads without errors', function (): void {
    artisan('mailboxes:sync')->expectsOutputToContain('0 mailboxes queued.')->assertSuccessful();
});

it('reminds members still clocked in every hour', function (): void {
    $remind = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'attendance:remind'));

    expect($remind)->not->toBeNull()
        ->and($remind->expression)->toBe('0 * * * *');
});

it('runs the clock-out reminder without errors', function (): void {
    artisan('attendance:remind')->expectsOutputToContain('Nobody to remind.')->assertSuccessful();
});

it('deals with expired services daily, after the monthly invoice run', function (): void {
    $expire = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'services:expire'));

    expect($expire)->not->toBeNull()
        ->and($expire->expression)->toBe('0 1 * * *');
});

it('checks for a newer MomCRM release once a day, unless turned off', function (): void {
    $check = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'momcrm:check-for-updates'));

    expect($check)->not->toBeNull()
        ->and($check->expression)->toBe('17 4 * * *')
        ->and($check->filtersPass(app()))->toBeTrue();

    config()->set('app.check_for_updates', false);

    expect($check->filtersPass(app()))->toBeFalse();
});

it('says when a newer MomCRM release is out', function (): void {
    installedVersion('0.1.0');
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::response([
        'tag_name' => 'v0.2.0',
        'html_url' => 'https://github.com/momcrm/momcrm/releases/tag/v0.2.0',
    ])]);

    artisan('momcrm:check-for-updates')
        ->expectsOutputToContain('MomCRM 0.2.0 is available. This is 0.1.0.')
        ->assertSuccessful();
});

it('fails the update check when GitHub cannot be reached', function (): void {
    Http::preventStrayRequests();
    Http::fake([LATEST_RELEASE_URL => Http::response([], 502)]);

    artisan('momcrm:check-for-updates')
        ->expectsOutputToContain("Couldn't reach GitHub to check for updates.")
        ->assertFailed();
});

it('skips the update check when it is turned off', function (): void {
    config()->set('app.check_for_updates', false);
    Http::preventStrayRequests();
    Http::fake();

    artisan('momcrm:check-for-updates')
        ->expectsOutputToContain('Update checks are turned off')
        ->assertSuccessful();

    Http::assertNothingSent();
});

it('records Horizon metrics every five minutes when the queue is on Redis', function (): void {
    $snapshot = collect(app(Schedule::class)->events())
        ->first(fn (Event $event): bool => str_contains((string) $event->command, 'horizon:snapshot'));

    expect($snapshot)->not->toBeNull()
        ->and($snapshot->expression)->toBe('*/5 * * * *');

    config()->set('queue.default', 'redis');

    expect($snapshot->filtersPass(app()))->toBeTrue();

    config()->set('queue.default', 'database');

    expect($snapshot->filtersPass(app()))->toBeFalse();
});
