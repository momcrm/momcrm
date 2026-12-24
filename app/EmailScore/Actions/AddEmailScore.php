<?php

declare(strict_types=1);

namespace App\EmailScore\Actions;

use App\EmailPreference\Properties\Email as PreferenceEmail;
use App\EmailScore\Properties\CreatedAt;
use App\EmailScore\Properties\Email;
use App\EmailScore\Properties\Id;
use App\EmailScore\Properties\Score;
use App\EmailScore\Properties\TeamId;
use App\EmailScore\Properties\UpdatedAt;
use App\Shared\Table;
use Illuminate\Support\Facades\DB;

/**
 * Gives an address points with a team for taking to its marketing emails.
 * How many an opened email and a followed link are worth is the
 * installation's to set.
 */
final class AddEmailScore
{
    /**
     * Points for the first time an email was opened, and for the first
     * time a link in it was followed. Opening an email again, or following
     * more of its links, earns nothing more.
     */
    public static function forEngagement(?string $teamId, ?string $email, bool $opened, bool $clicked): void
    {
        self::toAddress(
            $teamId,
            $email,
            ($opened ? config()->integer('marketing.scoring.opened') : 0) + ($clicked ? config()->integer('marketing.scoring.clicked') : 0),
        );
    }

    /**
     * Adds the points in one statement, so two emails read at the same
     * moment are both counted.
     */
    public static function toAddress(?string $teamId, ?string $email, int $points): void
    {
        $email = PreferenceEmail::normalise($email);

        if ($teamId === null || $email === null || $points <= 0) {
            return;
        }

        $now = now();

        DB::table(Table::EmailScores->value)->upsert(
            [[
                Id::getDatabaseTableColumnName() => Id::generate()->toString(),
                TeamId::getDatabaseTableColumnName() => $teamId,
                Email::getDatabaseTableColumnName() => $email,
                Score::getDatabaseTableColumnName() => $points,
                CreatedAt::getDatabaseTableColumnName() => $now,
                UpdatedAt::getDatabaseTableColumnName() => $now,
            ]],
            ['team_id', 'email'],
            [
                Score::getDatabaseTableColumnName() => DB::raw('email_scores.score + EXCLUDED.score'),
                UpdatedAt::getDatabaseTableColumnName() => $now,
            ],
        );
    }
}
