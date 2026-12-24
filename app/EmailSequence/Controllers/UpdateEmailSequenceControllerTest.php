<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

it('saves the name, the segment and where answers go', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->put(route('sequences.update', $sequence), ['name' => '  Welcome ', 'reply_to' => ' sales@acme.test ', 'segment_id' => $segment->id])
        ->assertRedirect(route('sequences.show', $sequence))
        ->assertSessionHasNoErrors();

    expect($sequence->refresh()->only(['name', 'reply_to', 'segment_id', 'status']))->toBe(['name' => 'Welcome', 'reply_to' => 'sales@acme.test', 'segment_id' => $segment->id, 'status' => 'draft']);
});

it('keeps the segment once the sequence has been turned on, but still saves the rest', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $other = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $sequence = EmailSequenceEloquentModel::factory()->to($segment)->paused()->create(['name' => 'As it was']);

    actingAs($user)
        ->put(route('sequences.update', $sequence), ['name' => 'Changed', 'segment_id' => $other->id])
        ->assertSessionHasErrors(['segment_id' => 'The segment cannot be changed once the sequence has been turned on.']);

    expect($sequence->refresh()->only(['name', 'segment_id']))->toBe(['name' => 'As it was', 'segment_id' => $segment->id]);

    actingAs($user)
        ->put(route('sequences.update', $sequence), ['name' => 'Changed', 'reply_to' => '', 'segment_id' => $segment->id])
        ->assertSessionHasNoErrors();

    expect($sequence->refresh()->only(['name', 'reply_to', 'segment_id']))->toBe(['name' => 'Changed', 'reply_to' => null, 'segment_id' => $segment->id]);
});

it('refuses what makes no sense', function (array $data, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'As it was']);

    actingAs($user)->put(route('sequences.update', $sequence), ['name' => 'Changed', ...$data])->assertSessionHasErrors($field);

    expect($sequence->refresh()->name)->toBe('As it was');
})->with([
    'no name' => [['name' => ' '], 'name'],
    'a name too long' => [['name' => str_repeat('a', 101)], 'name'],
    'a reply address that is not one' => [['reply_to' => 'sales'], 'reply_to'],
    "another team's segment" => [fn (): array => ['segment_id' => SegmentEloquentModel::factory()->create()->id], 'segment_id'],
]);

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'As it was']);

    actingAs($member)->put(route('sequences.update', $sequence), ['name' => 'Changed'])->assertForbidden();

    expect($sequence->refresh()->name)->toBe('As it was');
});

it("does not change another team's sequence", function (): void {
    $sequence = EmailSequenceEloquentModel::factory()->create(['name' => 'As it was']);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->put(route('sequences.update', $sequence), ['name' => 'Changed'])
        ->assertNotFound();

    expect($sequence->refresh()->name)->toBe('As it was');
});

it('requires authentication', function (): void {
    put(route('sequences.update', EmailSequenceEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
