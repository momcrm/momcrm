<?php

declare(strict_types=1);

namespace App\Team\Actions;

use App\Attachment\Actions\CreateAttachment;
use App\Team\Exceptions\CouldNotStoreTeamLogo;
use App\Team\Team;
use App\Team\TeamLogo;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

/**
 * Gives a team a new logo, or takes its logo off when there is no file. The
 * one it had is deleted once the team no longer points at it.
 */
final readonly class ChangeTeamLogo
{
    public function __construct(
        private Team $team,
        private ?UploadedFile $file,
    ) {}

    /**
     * @throws CouldNotStoreTeamLogo
     */
    public function __invoke(): Team
    {
        $previousPath = $this->team->getLogoPath()->toNullableString();

        $team = UpdateTeam::fromTeam($this->team->setLogoPath($this->file === null ? null : $this->store($this->file)));

        TeamLogo::delete($previousPath);

        return $team;
    }

    /**
     * @throws CouldNotStoreTeamLogo
     */
    public static function to(Team $team, UploadedFile $file): Team
    {
        return new self($team, $file)->handle();
    }

    public static function remove(Team $team): Team
    {
        return new self($team, null)->handle();
    }

    /**
     * @throws CouldNotStoreTeamLogo
     */
    public function handle(): Team
    {
        return $this->__invoke();
    }

    /**
     * @throws CouldNotStoreTeamLogo
     */
    public function execute(): Team
    {
        return $this->__invoke();
    }

    /**
     * Each logo has a name of its own, so its address changes with it and no
     * mail program or browser goes on showing the one before.
     *
     * @throws CouldNotStoreTeamLogo
     */
    private function store(UploadedFile $file): string
    {
        $extension = $file->getMimeType() === TeamLogo::MIME_TYPES['png'] ? 'png' : 'jpg';
        $path = $file->storeAs(TeamLogo::folder($this->team->getId()->toString()), Str::random(16).'.'.$extension, CreateAttachment::disk());

        if ($path === false) {
            throw CouldNotStoreTeamLogo::writeFailed();
        }

        return $path;
    }
}
