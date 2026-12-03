<?php

declare(strict_types=1);

namespace App\Release;

use App\Release\Actions\CheckForUpdates;
use App\Release\Hosts\GitCheckout;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;

/**
 * Updates a git checkout of MomCRM to a release, step by step, recording each
 * one so the Environment page can follow along. The page's Update button
 * starts it in the background; it can also be run by hand.
 */
final class UpdateCommand extends Command
{
    /**
     * @var string
     */
    protected $signature = 'momcrm:update
        {version? : The release to update to, such as 0.4.0. The newest one the update check found by default}';

    /**
     * @var string
     */
    protected $description = 'Update this git checkout of MomCRM to a newer release';

    public function handle(InstalledVersion $installed): int
    {
        $version = $this->argument('version') ?? CheckForUpdates::latest()['version'] ?? null;

        if (! is_string($version) || preg_match('/^'.InstalledVersion::VERSION_PATTERN.'$/', $version) !== 1) {
            $this->components->error(__('Say which release to update to, such as 0.4.0, or run momcrm:check-for-updates first.'));

            return self::FAILURE;
        }

        $current = $installed->version();

        if ($current !== null && version_compare($version, $current, '<=')) {
            $this->components->info(__('MomCRM is already :version.', ['version' => $current]));

            return self::SUCCESS;
        }

        $unavailableBecause = GitCheckout::unavailableBecause();

        if ($unavailableBecause !== null) {
            $this->components->error($unavailableBecause);

            return self::FAILURE;
        }

        UpdateProgress::start(UpdateMethodEnum::Git, $version);

        foreach (GitCheckout::steps($version) as $step) {
            UpdateProgress::step($step['label']);
            $result = Process::path(base_path())->timeout(1800)->run($step['command']);
            $this->components->twoColumnDetail($step['label'], $result->successful() ? '<fg=green>DONE</>' : '<fg=red>FAILED</>');

            if ($result->failed()) {
                $message = $step['failure'] ?? __('":step" failed, so the update stopped there.', ['step' => $step['label']]);
                UpdateProgress::fail($message, $result->errorOutput().$result->output());
                $this->components->error($message);
                $this->line($result->errorOutput().$result->output());

                return self::FAILURE;
            }
        }

        UpdateProgress::clear();
        $this->components->info(__('MomCRM is now :version.', ['version' => $version]));

        return self::SUCCESS;
    }
}
