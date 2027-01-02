<?php

declare(strict_types=1);

namespace App\User\Actions;

use App\Activity\Actions\PurgeAccountActivities;
use App\AiConnection\Actions\DisconnectAiApp;
use App\AiConnection\Actions\FindAiConnection;
use App\Attachment\Actions\CreateAttachment;
use App\AuditLog\Actions\PurgeAccountAuditLogs;
use App\Team\Actions\FindTeam;
use App\Team\BeforeTeamIsDeleted;
use App\Team\Team;
use App\User\Properties\Id;
use App\User\User;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

final readonly class DeleteUser
{
    public function __construct(
        private User $user,
    ) {}

    /**
     * Delete the user. Teams they own are removed by the owner_id cascade,
     * and so are the files those teams uploaded.
     *
     * What BeforeTeamIsDeleted asks for runs first, for every team they own:
     * if it fails for one, nothing is deleted.
     *
     * Their account-level activity and audit rows go too, including the audit
     * row of this deletion; team rows stay with the actor nulled by the FK.
     *
     * @throws Throwable
     */
    public function __invoke(): User
    {
        $userId = $this->user->getId()->toString();
        $ownedTeams = self::prepareTeamsOwnedBy($this->user);

        DB::transaction(function () use ($userId, $ownedTeams): void {
            // Theirs, and the ones others connected to the teams that go.
            DisconnectAiApp::fromAiConnections(FindAiConnection::allForUser($userId));

            foreach ($ownedTeams as $team) {
                DisconnectAiApp::fromAiConnections(FindAiConnection::allForTeam($team->getId()->toString()));
            }

            PurgeAccountActivities::fromUserId($userId);
            PurgeAccountAuditLogs::fromUserId($userId);

            UserEloquentModel::query()
                ->where(Id::getDatabaseTableColumnName(), $userId)
                ->first()
                ?->delete();

            PurgeAccountAuditLogs::fromUserId($userId);
        });

        foreach ($ownedTeams as $team) {
            Storage::disk(CreateAttachment::disk())->deleteDirectory('attachments/'.$team->getId()->toString());
        }

        return $this->user;
    }

    /**
     * Run what BeforeTeamIsDeleted asks for on every team the user owns,
     * without deleting anything. Call it before signing them out, so that if
     * it fails they are still signed in and are told.
     *
     * @return list<Team> The teams they own.
     *
     * @throws Throwable
     */
    public static function prepareTeamsOwnedBy(User $user): array
    {
        $teams = array_values(FindTeam::allOwnedBy($user->getId()->toString())->all());

        foreach ($teams as $team) {
            resolve(BeforeTeamIsDeleted::class)->run($team);
        }

        return $teams;
    }

    /**
     * @throws Throwable
     */
    public static function fromUser(User $user): User
    {
        return new self($user)->handle();
    }

    /**
     * @throws Throwable
     */
    public function handle(): User
    {
        return $this->__invoke();
    }

    /**
     * @throws Throwable
     */
    public function execute(): User
    {
        return $this->__invoke();
    }
}
