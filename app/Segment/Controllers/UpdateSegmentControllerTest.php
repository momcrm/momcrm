<?php

declare(strict_types=1);

use App\Segment\SegmentEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

it('renames a segment and leaves its filters alone', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Old', 'filters' => ['owner' => 'none']]);

    actingAs($user)
        ->from(route('segments.index'))
        ->put(route('segments.update', $segment->id), ['name' => ' New '])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('segments.index'));

    expect($segment->fresh()->only(['name', 'filters']))->toEqual(['name' => 'New', 'filters' => ['owner' => 'none']]);
});

it('replaces the filters with those its list has on, by the rules of its own list', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->ofContacts()->create(['team_id' => $user->current_team_id, 'name' => 'Portal users', 'filters' => ['portal' => '1']]);

    actingAs($user)
        ->put(route('segments.update', $segment->id), ['filters' => ['primary' => '1', 'owner' => 'none', 'marketing' => 'none']])
        ->assertSessionHasNoErrors();

    expect($segment->fresh()->only(['name', 'target', 'filters']))->toEqual([
        'name' => 'Portal users',
        'target' => 'contact',
        'filters' => ['primary' => '1', 'marketing' => 'none'],
    ]);
});

it('may keep its own name, but not take another segment\'s', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Mine']);
    SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Taken']);

    actingAs($user)->put(route('segments.update', $segment->id), ['name' => 'Mine'])->assertSessionHasNoErrors();
    actingAs($user)->put(route('segments.update', $segment->id), ['name' => 'Taken'])->assertSessionHasErrors(['name' => 'There is already a segment with this name.']);
    actingAs($user)->put(route('segments.update', $segment->id), ['name' => ''])->assertSessionHasErrors(['name' => 'The name field is required.']);

    expect($segment->fresh()->name)->toBe('Mine');
});

it("returns not found for another team's segment", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['name' => 'Theirs']);

    actingAs($user)->put(route('segments.update', $segment->id), ['name' => 'Mine now'])->assertNotFound();

    expect(SegmentEloquentModel::query()->withoutGlobalScopes()->find($segment->id)?->name)->toBe('Theirs');
});

it('asks a guest to log in', function (): void {
    put(route('segments.update', SegmentEloquentModel::factory()->create()->id), ['name' => 'New'])->assertRedirect(route('login'));
});
