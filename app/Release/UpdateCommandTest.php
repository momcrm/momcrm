<?php

declare(strict_types=1);

use App\Release\UpdateProgress;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;

use function Illuminate\Support\php_binary;
use function Pest\Laravel\artisan;

beforeEach(function (): void {
    installedVersion('0.3.0');
    config()->set('app.installed_with', 'git');
    app()->detectEnvironment(fn (): string => 'production');
});

it('checks out the release, installs it and restarts the workers', function (): void {
    Process::fake();

    artisan('momcrm:update', ['version' => '0.4.0'])->assertSuccessful();

    Process::assertRanInOrder([
        ['git', 'fetch', '--tags', '--force'],
        ['git', 'diff', '--quiet', 'HEAD'],
        ['git', 'checkout', '--quiet', 'v0.4.0'],
        ['composer', 'install', '--no-dev', '--no-interaction', '--optimize-autoloader'],
        ['npm', 'ci'],
        ['npm', 'run', 'build'],
        [php_binary(), 'artisan', 'momcrm:install', '--no-interaction', '--skip-assets'],
        [php_binary(), 'artisan', 'queue:restart'],
    ]);
    expect(UpdateProgress::present('0.3.0'))->toBeNull();
});

it('stops before changing anything when the folder has changes of its own', function (): void {
    Process::fake(["'git' 'diff' *" => Process::result(exitCode: 1), '*' => Process::result()]);

    artisan('momcrm:update', ['version' => '0.4.0'])->assertFailed();

    Process::assertRanInOrder([['git', 'fetch', '--tags', '--force'], ['git', 'diff', '--quiet', 'HEAD']]);
    expect(UpdateProgress::present('0.3.0'))
        ->status->toBe('failed')
        ->message->toBe('The folder has changes of its own, which updating would overwrite. Commit or undo them, then update again.');
});

it('stops at the step that failed, with its output', function (): void {
    Process::fake([
        "'npm' 'run' 'build'" => Process::result(errorOutput: 'vite: command not found', exitCode: 127),
        '*' => Process::result(),
    ]);

    artisan('momcrm:update', ['version' => '0.4.0'])->assertFailed();

    expect(UpdateProgress::present('0.3.0'))
        ->message->toBe('"Building the front end" failed, so the update stopped there.')
        ->output->toBe('vite: command not found');
    Process::assertDidntRun(fn (PendingProcess $process): bool => in_array('queue:restart', (array) $process->command, true));
});

it('does nothing on a release this copy already is', function (): void {
    Process::fake();

    artisan('momcrm:update', ['version' => '0.3.0'])->assertSuccessful();

    Process::assertNothingRan();
});

it('refuses a version that is not a release number', function (): void {
    Process::fake();

    artisan('momcrm:update', ['version' => 'main; rm -rf /'])->assertFailed();

    Process::assertNothingRan();
});

it('never changes a development copy', function (): void {
    app()->detectEnvironment(fn (): string => 'local');
    Process::fake();

    artisan('momcrm:update', ['version' => '0.4.0'])
        ->expectsOutputToContain('Only a live install (APP_ENV=production) updates itself')
        ->assertFailed();

    Process::assertNothingRan();
});
