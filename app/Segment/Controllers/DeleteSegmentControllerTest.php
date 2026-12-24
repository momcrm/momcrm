<?php

declare(strict_types=1);

use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('deletes the segment and leaves the people it matched', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->delete(route('segments.destroy', $segment->id))->assertRedirect(route('segments.index'));

    expect(SegmentEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0)
        ->and(LeadEloquentModel::query()->withoutGlobalScopes()->count())->toBe(1);
});

it("returns not found for another team's segment", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create();

    actingAs($user)->delete(route('segments.destroy', $segment->id))->assertNotFound();

    expect(SegmentEloquentModel::query()->withoutGlobalScopes()->count())->toBe(1);
});

it('asks a guest to log in', function (): void {
    delete(route('segments.destroy', SegmentEloquentModel::factory()->create()->id))->assertRedirect(route('login'));
});
