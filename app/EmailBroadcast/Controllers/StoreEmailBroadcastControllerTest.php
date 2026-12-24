<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('starts a draft whose answers go to whoever starts it, and opens it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'ada@crm.test']);

    $response = actingAs($user)->post(route('broadcasts.store'));

    $broadcast = EmailBroadcastEloquentModel::query()->withoutGlobalScopes()->sole();
    $response->assertRedirect(route('broadcasts.show', $broadcast->id));

    expect($broadcast->only(['team_id', 'subject', 'body', 'reply_to', 'segment_id', 'status', 'created_by']))->toBe([
        'team_id' => $user->current_team_id,
        'subject' => null,
        'body' => null,
        'reply_to' => 'ada@crm.test',
        'segment_id' => null,
        'status' => 'draft',
        'created_by' => $user->id,
    ]);
});

it('starts a draft as a copy of an earlier broadcast', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $sent = EmailBroadcastEloquentModel::factory()->to($segment)->sent()->create(['subject' => 'December news', 'body' => 'Hi', 'reply_to' => 'sales@acme.test']);

    actingAs($user)->post(route('broadcasts.store'), ['copy' => $sent->id])->assertRedirect();

    $draft = EmailBroadcastEloquentModel::query()->withoutGlobalScopes()->whereKeyNot($sent->id)->sole();

    expect($draft->only(['subject', 'body', 'reply_to', 'segment_id', 'segment_name', 'status', 'started_at', 'finished_at']))->toBe([
        'subject' => 'December news',
        'body' => 'Hi',
        'reply_to' => 'sales@acme.test',
        'segment_id' => $segment->id,
        'segment_name' => null,
        'status' => 'draft',
        'started_at' => null,
        'finished_at' => null,
    ]);
});

it("starts a blank draft when asked to copy another team's broadcast", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $theirs = EmailBroadcastEloquentModel::factory()->create(['subject' => 'Not yours']);

    actingAs($user)->post(route('broadcasts.store'), ['copy' => $theirs->id])->assertRedirect();

    expect(EmailBroadcastEloquentModel::query()->withoutGlobalScopes()->where('team_id', $user->current_team_id)->sole()->subject)->toBeNull();
});

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();

    actingAs($member)->post(route('broadcasts.store'))->assertForbidden();

    expect(EmailBroadcastEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('requires authentication', function (): void {
    post(route('broadcasts.store'))->assertRedirect(route('login'));
});
