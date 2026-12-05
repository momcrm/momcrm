<?php

declare(strict_types=1);

namespace App\Team;

use Closure;

/**
 * What must happen before a team is deleted for good, whether its owner
 * deletes their account or whoever runs the installation deletes the team.
 * The app itself needs nothing: something that holds on to a team outside the
 * database, such as a paid subscription on a hosted install, says what from
 * its service provider:
 *
 *     $this->callAfterResolving(BeforeTeamIsDeleted::class, fn (BeforeTeamIsDeleted $before) => $before
 *         ->using(fn (Team $team) => CancelSubscription::forTeam($team)));
 *
 * It runs before anything is deleted. If it throws, the team is kept, and so
 * is the account of an owner who was deleting it, so nobody keeps paying for a
 * team that is gone. It may run more than once for a team, so it must do no
 * harm the second time.
 */
final class BeforeTeamIsDeleted
{
    /**
     * @var (Closure(Team): void)|null
     */
    private ?Closure $callback = null;

    /**
     * @param  Closure(Team): void  $callback
     */
    public function using(Closure $callback): self
    {
        $this->callback = $callback;

        return $this;
    }

    public function run(Team $team): void
    {
        if ($this->callback !== null) {
            ($this->callback)($team);
        }
    }
}
