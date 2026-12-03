<?php

declare(strict_types=1);

use App\Release\Actions\StartUpdate;
use App\Release\UpdateMethodEnum;
use App\Release\UpdateProgress;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

/*
 * A git update runs only on a live install, and switching a request test to
 * production turns CSRF checks back on, so it is started here directly.
 */
it('starts a git update in the background on a live install', function (): void {
    installedVersion('0.3.0');
    Http::preventStrayRequests();
    latestRelease('0.4.0');
    app()->detectEnvironment(fn (): string => 'production');
    Process::fake();

    expect(StartUpdate::by(UpdateMethodEnum::Git))->toBe('Updating to MomCRM 0.4.0. This takes a few minutes.')
        ->and(UpdateProgress::present('0.3.0'))->method->toBe('git');

    Process::assertRan(fn (PendingProcess $process): bool => is_string($process->command)
        && str_starts_with($process->command, 'nohup ')
        && str_contains($process->command, "'momcrm:update' '0.4.0'")
        && str_ends_with($process->command, ' 2>&1 &'));
});
