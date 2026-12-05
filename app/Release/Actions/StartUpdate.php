<?php

declare(strict_types=1);

namespace App\Release\Actions;

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityTypeEnum;
use App\Release\Exceptions\CouldNotUpdate;
use App\Release\Hosts\Coolify;
use App\Release\Hosts\GitCheckout;
use App\Release\Hosts\Railway;
use App\Release\InstalledVersion;
use App\Release\UpdateMethodEnum;
use App\Release\UpdateProgress;
use App\Release\UpdateStatus;
use App\UpdateConnection\Actions\FindUpdateConnection;
use App\UpdateConnection\UpdateConnection;

/**
 * The Environment page's one-click Update: moves this copy to the newest
 * release the update check found, the way it is installed. A new major
 * version is never started this way, because its changelog lists steps to
 * do by hand.
 */
final readonly class StartUpdate
{
    public function __construct(
        private UpdateMethodEnum $method,
        private ?string $startedById = null,
    ) {}

    /**
     * @return string What the platform admin is told.
     *
     * @throws CouldNotUpdate
     */
    public function __invoke(): string
    {
        $installed = app(InstalledVersion::class)->version();
        $version = CheckForUpdates::latest()['version'] ?? null;

        if ($version === null || ! UpdateStatus::isUpdateAvailable()) {
            throw CouldNotUpdate::because(__('MomCRM is up to date.'));
        }

        if (UpdateStatus::isMajorUpdate()) {
            throw CouldNotUpdate::because(__(':version is a new major version. Follow its changelog to update by hand.', ['version' => $version]));
        }

        if (UpdateProgress::isRunning($installed)) {
            throw CouldNotUpdate::because(__('An update is already under way.'));
        }

        $message = match ($this->method) {
            UpdateMethodEnum::Railway => $this->onRailway($version),
            UpdateMethodEnum::Coolify => $this->onCoolify($version),
            UpdateMethodEnum::Git => $this->fromGit($version),
        };

        RecordActivity::for(
            type: ActivityTypeEnum::UpdateStarted,
            userId: $this->startedById,
            details: ['from' => $installed ?? '', 'to' => $version, 'method' => $this->method->value],
        );

        return $message;
    }

    /**
     * @throws CouldNotUpdate
     */
    public static function by(UpdateMethodEnum $method, ?string $startedById = null): string
    {
        return new self($method, $startedById)->handle();
    }

    /**
     * @throws CouldNotUpdate
     */
    public function handle(): string
    {
        return $this->__invoke();
    }

    /**
     * @throws CouldNotUpdate
     */
    public function execute(): string
    {
        return $this->__invoke();
    }

    /**
     * @throws CouldNotUpdate
     */
    private function onRailway(string $version): string
    {
        $services = Railway::update($this->connection()->token(), $version);
        UpdateProgress::start(UpdateMethodEnum::Railway, $version);

        return __('Railway is deploying MomCRM :version to :services. It restarts in a few minutes.', [
            'version' => $version,
            'services' => implode(', ', $services),
        ]);
    }

    /**
     * @throws CouldNotUpdate
     */
    private function onCoolify(string $version): string
    {
        $connection = $this->connection();
        Coolify::update($connection->setting('url'), $connection->setting('application'), $connection->token(), $version);
        UpdateProgress::start(UpdateMethodEnum::Coolify, $version);

        return __('Coolify is deploying MomCRM :version. It restarts in a few minutes.', ['version' => $version]);
    }

    /**
     * @throws CouldNotUpdate
     */
    private function fromGit(string $version): string
    {
        $unavailableBecause = GitCheckout::unavailableBecause();

        if ($unavailableBecause !== null) {
            throw CouldNotUpdate::because($unavailableBecause);
        }

        UpdateProgress::start(UpdateMethodEnum::Git, $version);
        GitCheckout::start($version);

        return __('Updating to MomCRM :version. This takes a few minutes.', ['version' => $version]);
    }

    /**
     * @throws CouldNotUpdate
     */
    private function connection(): UpdateConnection
    {
        return FindUpdateConnection::forMethod($this->method)
            ?? throw CouldNotUpdate::because(__('Give MomCRM a :host token first.', ['host' => $this->method->label()]));
    }
}
