<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

it('saves a draft', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->from(route('broadcasts.show', $broadcast))
        ->put(route('broadcasts.update', $broadcast), ['subject' => '  January news ', 'body' => "Hi {{first_name}}\n\nNews.", 'reply_to' => ' sales@acme.test ', 'segment_id' => $segment->id])
        ->assertRedirect(route('broadcasts.show', $broadcast))
        ->assertSessionHasNoErrors();

    expect($broadcast->refresh()->only(['subject', 'body', 'reply_to', 'segment_id', 'status']))->toBe([
        'subject' => 'January news',
        'body' => "Hi {{first_name}}\n\nNews.",
        'reply_to' => 'sales@acme.test',
        'segment_id' => $segment->id,
        'status' => 'draft',
    ]);
});

it('lets a draft be emptied', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $broadcast = EmailBroadcastEloquentModel::factory()->to($segment)->create(['reply_to' => 'sales@acme.test']);

    actingAs($user)
        ->put(route('broadcasts.update', $broadcast), ['subject' => '', 'body' => '', 'reply_to' => '', 'segment_id' => null])
        ->assertSessionHasNoErrors();

    expect($broadcast->refresh()->only(['subject', 'body', 'reply_to', 'segment_id']))->toBe(['subject' => null, 'body' => null, 'reply_to' => null, 'segment_id' => null]);
});

it('refuses what makes no sense', function (array $data, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'subject' => 'As it was']);

    actingAs($user)->put(route('broadcasts.update', $broadcast), $data)->assertSessionHasErrors($field);

    expect($broadcast->refresh()->subject)->toBe('As it was');
})->with([
    'a subject too long' => [['subject' => str_repeat('a', 201)], 'subject'],
    'a reply address that is not one' => [['reply_to' => 'sales'], 'reply_to'],
    "another team's segment" => [fn (): array => ['segment_id' => SegmentEloquentModel::factory()->create()->id], 'segment_id'],
]);

it('only changes a draft', function (string $state): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->{$state}()->create(['team_id' => $user->current_team_id, 'subject' => 'As it was']);

    actingAs($user)
        ->put(route('broadcasts.update', $broadcast), ['subject' => 'Changed'])
        ->assertSessionHasErrors(['broadcast' => 'Only a draft can be changed.']);

    expect($broadcast->refresh()->subject)->toBe('As it was');
})->with(['scheduled', 'sending', 'sent']);

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'subject' => 'As it was']);

    actingAs($member)->put(route('broadcasts.update', $broadcast), ['subject' => 'Changed'])->assertForbidden();

    expect($broadcast->refresh()->subject)->toBe('As it was');
});

it("does not change another team's broadcast", function (): void {
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['subject' => 'As it was']);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->put(route('broadcasts.update', $broadcast), ['subject' => 'Changed'])
        ->assertNotFound();

    expect($broadcast->refresh()->subject)->toBe('As it was');
});

it('requires authentication', function (): void {
    put(route('broadcasts.update', EmailBroadcastEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
