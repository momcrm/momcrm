<?php

declare(strict_types=1);

namespace App\TimeEntry;

use App\Charge\Charge;
use App\Team\Actions\FindTeam;
use App\Ticket\Ticket;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Gate;

/**
 * Who may delete time logged on a ticket. Anyone who may work on the ticket
 * deletes their own. Someone else's is an owner's or admin's to delete, as
 * correcting other people's time is, and when it has a charge waiting to be
 * billed they need the right to delete that charge too.
 */
final class TimeEntryAccess
{
    public static function mayDelete(UserEloquentModel $user, TimeEntry $entry, Ticket $ticket, Charge $charge): bool
    {
        if (Gate::forUser($user)->denies('update', $ticket)) {
            return false;
        }

        if ($entry->getUserId()->toNullableString() === $user->id) {
            return true;
        }

        return Gate::forUser($user)->allows('manageAttendance', FindTeam::byId($entry->getTeamId()->toString()))
            && ($charge->isNull() || Gate::forUser($user)->allows('delete', $charge));
    }
}
