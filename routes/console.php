<?php

use App\Activity\ActivityEloquentModel;
use App\AiConnection\Actions\PruneAiApps;
use App\AuditLog\AuditLogEloquentModel;
use App\EmailBroadcast\Actions\RunEmailBroadcasts;
use App\EmailSequence\Actions\RunEmailSequences;
use App\Mailbox\Actions\SyncMailboxes;
use App\Release\Actions\CheckForUpdates;
use App\Release\UpdateStatus;
use App\Service\Actions\ExpireServices;
use App\Service\Actions\RunServiceInvoices;
use App\Shift\Actions\RemindOpenShifts;
use App\Ticket\Actions\RemindDueTickets;
use App\Ticket\Actions\WarnSlaTickets;
use App\User\Actions\SetPlatformAdmin;
use Carbon\CarbonImmutable;
use Illuminate\Console\Command;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Composer's post-update-cmd runs this after `composer update`. Boost's files are
// gitignored, so machines that never ran `boost:install` have no boost.json and
// `boost:update` would fail the whole Composer command; skip it there instead.
Artisan::command('app:boost-update', function (): int {
    if (! file_exists(base_path('boost.json'))) {
        $this->components->info('Laravel Boost is not set up here; skipping boost:update. Run `php artisan boost:install` to set it up.');

        return Command::SUCCESS;
    }

    return $this->call('boost:update');
})->purpose('Update Laravel Boost guidelines and skills when Boost is set up');

// Deletes audit log and activity rows past their retention (config/audit.php).
// Models are listed because model:prune only discovers app/Models by default.
Schedule::command('model:prune', [
    '--model' => [AuditLogEloquentModel::class, ActivityEloquentModel::class],
])->daily();

// Tells assignees about their open tickets due tomorrow.
Artisan::command('tickets:remind-due', function (): int {
    $this->components->info(__(':count reminders sent.', ['count' => RemindDueTickets::run()]));

    return Command::SUCCESS;
})->purpose('Notify assignees of open tickets due tomorrow');

Schedule::command('tickets:remind-due')->dailyAt('07:00');

// Begins scheduled broadcasts whose time has come, and queues the next batch of
// each one that is going out: a batch a minute keeps a broadcast to the rate in
// config/marketing.php.
Artisan::command('broadcasts:run', function (): int {
    $this->components->info(__(':count broadcasts moved along.', ['count' => RunEmailBroadcasts::run()]));

    return Command::SUCCESS;
})->purpose('Begin due broadcasts and send the next batch of those going out');

Schedule::command('broadcasts:run')->everyMinute()->withoutOverlapping(5);

// Queues a run of each sequence that is on: it sends the emails that are due
// and, every ten minutes, looks at its segment for people who joined or left.
Artisan::command('sequences:run', function (): int {
    $this->components->info(__(':count sequences moved along.', ['count' => RunEmailSequences::run()]));

    return Command::SUCCESS;
})->purpose('Send the due emails of sequences that are on');

Schedule::command('sequences:run')->everyMinute()->withoutOverlapping(5);

// Warns assignees before a ticket's SLA response or resolution runs out.
Artisan::command('tickets:warn-sla', function (): int {
    $this->components->info(__(':count SLA warnings sent.', ['count' => WarnSlaTickets::run()]));

    return Command::SUCCESS;
})->purpose('Warn assignees of tickets about to miss their SLA');

Schedule::command('tickets:warn-sla')->everyFiveMinutes()->withoutOverlapping(10);

// Tells members still clocked in well after their day should have ended.
// It never clocks anyone out: a guessed time would end up in payroll.
Artisan::command('attendance:remind', function (): int {
    $this->components->info(trans_choice('{0} Nobody to remind.|{1} 1 reminder sent.|[2,*] :count reminders sent.', RemindOpenShifts::run()));

    return Command::SUCCESS;
})->purpose('Remind members who are still clocked in after their day');

Schedule::command('attendance:remind')->hourly();

// Reads new mail from every connected mailbox, one queued job per mailbox.
Artisan::command('mailboxes:sync', function (): int {
    $this->components->info(__(':count mailboxes queued.', ['count' => SyncMailboxes::run()]));

    return Command::SUCCESS;
})->purpose('Read new mail from every connected mailbox');

Schedule::command('mailboxes:sync')->everyFiveMinutes()->withoutOverlapping(10);

// Makes the month's invoices from customers' services, as Amphora's monthly
// invoice run does. Companies billed by hand get drafts; those billed
// automatically have theirs emailed to the contacts who get invoices, or left
// as drafts, and named, when nobody can be emailed. Safe to run again:
// periods already invoiced are skipped.
Artisan::command('services:invoice {--date= : Bill as if it were this day, YYYY-MM-DD} {--team= : Only this team}', function (): int {
    $date = $this->option('date');
    $team = $this->option('team');
    $result = RunServiceInvoices::on(
        is_string($date) && $date !== '' ? CarbonImmutable::parse($date) : CarbonImmutable::today(),
        is_string($team) && $team !== '' ? $team : null,
    );

    if ($result['drafted'] > 0 || $result['sent'] === 0) {
        $this->components->info(trans_choice('{0} No invoices to draft.|{1} 1 invoice drafted.|[2,*] :count invoices drafted.', $result['drafted']));
    }

    if ($result['sent'] > 0) {
        $this->components->info(trans_choice('{1} 1 invoice sent.|[2,*] :count invoices sent.', $result['sent']));
    }

    if ($result['unsent'] !== []) {
        $this->components->warn(__('Left as drafts, as no contact with an email gets invoices: :names.', ['names' => implode(', ', $result['unsent'])]));
    }

    return Command::SUCCESS;
})->purpose("Invoice customers' services that are due, emailing those billed automatically");

Schedule::command('services:invoice')->monthlyOn(2, '00:00');

// Deals with services past their expiry date: one that renews by itself has
// its expiry date moved on by its billing period, any other is turned off
// once everything it owes up to its expiry date has been billed, and left on
// until then. Runs at 01:00, after the monthly invoice run at midnight on the
// 2nd. Safe to run again.
Artisan::command('services:expire {--date= : As if it were this day, YYYY-MM-DD}', function (): int {
    $date = $this->option('date');
    $result = ExpireServices::on(is_string($date) && $date !== '' ? CarbonImmutable::parse($date) : CarbonImmutable::today());

    $this->components->info(trans_choice('{0} No services renewed.|{1} 1 service renewed.|[2,*] :count services renewed.', $result['renewed']));
    $this->components->info(trans_choice('{0} No services turned off.|{1} 1 service turned off.|[2,*] :count services turned off.', $result['turned_off']));

    if ($result['left_on'] > 0) {
        $this->components->warn(trans_choice('{1} 1 expired service left on until what it owes up to its expiry date is billed.|[2,*] :count expired services left on until what they owe up to their expiry date is billed.', $result['left_on']));
    }

    return Command::SUCCESS;
})->purpose('Renew services past their expiry date that renew by themselves, and turn off the others');

Schedule::command('services:expire')->dailyAt('01:00');

// Platform admins look after the installation itself, such as its `.env`.
// There is no page for this, so no team owner can make themselves one.
Artisan::command('users:platform-admin {email} {--revoke : Stop them being a platform admin}', function (string $email): int {
    $isPlatformAdmin = ! $this->option('revoke');

    if (SetPlatformAdmin::forEmail($email, $isPlatformAdmin)->isNull()) {
        $this->components->error(__('Nobody has the email address :email.', ['email' => $email]));

        return Command::FAILURE;
    }

    $this->components->info($isPlatformAdmin
        ? __(':email is now a platform admin.', ['email' => $email])
        : __(':email is no longer a platform admin.', ['email' => $email]));

    return Command::SUCCESS;
})->purpose('Make someone a platform admin, who can manage the environment');

// Clears what AI apps signed in with once it has run out, and forgets the apps
// nobody has connected for a month. Any app can make itself known to MomCRM,
// so without this the list only grows.
Artisan::command('ai-apps:prune', function (): int {
    $this->call('passport:purge');
    $this->components->info(trans_choice('{0} No AI apps to forget.|{1} 1 AI app forgotten.|[2,*] :count AI apps forgotten.', PruneAiApps::run()));

    return Command::SUCCESS;
})->purpose('Clear expired AI app sign-ins and apps nobody connected');

Schedule::command('ai-apps:prune')->dailyAt('03:40');

// Asks GitHub for MomCRM's newest release, so platform admins see on the
// Environment page when this copy is behind. MOMCRM_CHECK_FOR_UPDATES=false
// turns it off.
Artisan::command('momcrm:check-for-updates', function (): int {
    if (! CheckForUpdates::isEnabled()) {
        $this->components->info(__('Update checks are turned off with MOMCRM_CHECK_FOR_UPDATES.'));

        return Command::SUCCESS;
    }

    if (! CheckForUpdates::run()) {
        $this->components->error(__("Couldn't reach GitHub to check for updates."));

        return Command::FAILURE;
    }

    $status = UpdateStatus::present();

    $this->components->info($status['is_update_available']
        ? __('MomCRM :latest is available. This is :installed.', ['latest' => $status['latest'], 'installed' => $status['installed']])
        : __('MomCRM is up to date.'));

    return Command::SUCCESS;
})->purpose('Check GitHub for a newer MomCRM release');

Schedule::command('momcrm:check-for-updates')->dailyAt('04:17')->when(fn (): bool => CheckForUpdates::isEnabled());

// The throughput and runtime charts on Horizon's metrics page. Only an install
// whose queue is on Redis runs Horizon; without Redis this would fail.
Schedule::command('horizon:snapshot')->everyFiveMinutes()->when(
    fn (): bool => Config::string('queue.connections.'.Config::string('queue.default').'.driver', '') === 'redis'
);
