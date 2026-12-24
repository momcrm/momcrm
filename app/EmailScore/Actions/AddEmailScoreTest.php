<?php

declare(strict_types=1);

use App\EmailScore\Actions\AddEmailScore;
use App\EmailScore\Actions\FindEmailScore;
use App\EmailScore\EmailScoreEloquentModel;
use App\Team\TeamEloquentModel;

it('adds points to an address, however it is typed, a team at a time', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $other = TeamEloquentModel::factory()->create();

    AddEmailScore::toAddress($team->id, ' Ada@Example.com ', 2);
    AddEmailScore::toAddress($team->id, 'ada@example.com', 3);
    AddEmailScore::toAddress($other->id, 'ada@example.com', 1);

    expect(EmailScoreEloquentModel::query()->where('team_id', $team->id)->sole()->only(['email', 'score']))->toBe(['email' => 'ada@example.com', 'score' => 5])
        ->and(FindEmailScore::forAddress($team->id, 'ADA@example.com'))->toBe(5)
        ->and(FindEmailScore::forAddress($other->id, 'ada@example.com'))->toBe(1)
        ->and(FindEmailScore::forAddress($team->id, 'nobody@example.com'))->toBe(0)
        ->and(FindEmailScore::forAddress($team->id, null))->toBe(0)
        ->and(FindEmailScore::forAddress(null, 'ada@example.com'))->toBe(0);
});

it('adds nothing for no address, no team or no points', function (): void {
    $team = TeamEloquentModel::factory()->create();

    AddEmailScore::toAddress($team->id, null, 2);
    AddEmailScore::toAddress($team->id, ' ', 2);
    AddEmailScore::toAddress(null, 'ada@example.com', 2);
    AddEmailScore::toAddress($team->id, 'ada@example.com', 0);
    AddEmailScore::toAddress($team->id, 'ada@example.com', -4);

    expect(EmailScoreEloquentModel::query()->count())->toBe(0);
});

it('gives what the installation says an opened email and a followed link are worth', function (): void {
    config(['marketing.scoring.opened' => 2, 'marketing.scoring.clicked' => 5]);
    $team = TeamEloquentModel::factory()->create();

    AddEmailScore::forEngagement($team->id, 'opened@example.com', opened: true, clicked: false);
    AddEmailScore::forEngagement($team->id, 'clicked@example.com', opened: false, clicked: true);
    AddEmailScore::forEngagement($team->id, 'both@example.com', opened: true, clicked: true);
    AddEmailScore::forEngagement($team->id, 'neither@example.com', opened: false, clicked: false);

    expect(FindEmailScore::forAddresses($team->id, ['Opened@example.com', 'clicked@example.com', 'both@example.com', 'neither@example.com', null]))
        ->toEqual(['opened@example.com' => 2, 'clicked@example.com' => 5, 'both@example.com' => 7]);
});

it('is worth one point to open an email and three to follow a link in one, unless set otherwise', function (): void {
    expect(config('marketing.scoring'))->toBe(['opened' => 1, 'clicked' => 3]);
});
