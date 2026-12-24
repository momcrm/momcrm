<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('starts a draft whose answers go to whoever starts it, and opens it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'ada@crm.test']);

    $response = actingAs($user)->post(route('sequences.store'));

    $sequence = EmailSequenceEloquentModel::query()->withoutGlobalScopes()->sole();
    $response->assertRedirect(route('sequences.show', $sequence->id));

    expect($sequence->only(['team_id', 'name', 'reply_to', 'segment_id', 'status', 'started_at', 'created_by']))->toBe([
        'team_id' => $user->current_team_id,
        'name' => 'Untitled sequence',
        'reply_to' => 'ada@crm.test',
        'segment_id' => null,
        'status' => 'draft',
        'started_at' => null,
        'created_by' => $user->id,
    ]);
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();

    actingAs($member)->post(route('sequences.store'))->assertForbidden();

    expect(EmailSequenceEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('requires authentication', function (): void {
    post(route('sequences.store'))->assertRedirect(route('login'));
});
