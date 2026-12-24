<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

it('shows the saved broadcast as its email will look', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['name' => 'Bright Spark', 'billing_address' => '1 High St, Perth']);
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'subject' => 'Hello {{first_name}}', 'body' => "# News\n\nHi {{first_name|there}}, **read on**."]);

    $response = actingAs($user)->postJson(route('broadcasts.preview', $broadcast))->assertOk();

    expect($response->json('subject'))->toBe('Hello Alex')
        ->and($response->json('html'))
        ->toContain('Bright Spark')
        ->toContain('<h1')
        ->toContain('Hi Alex, <strong')
        ->toContain('read on</strong>.')
        ->toContain('Unsubscribe')
        ->toContain('1 High St, Perth')
        ->not->toContain('/e/o/');
});

it('shows what is being written in place of what is saved, and keeps none of it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'subject' => 'Saved', 'body' => 'Saved body']);

    $response = actingAs($user)->postJson(route('broadcasts.preview', $broadcast), ['subject' => 'For {{company}}', 'body' => ''])->assertOk();

    expect($response->json('subject'))->toBe('For Acme Pty Ltd')
        ->and($response->json('html'))->not->toContain('Saved body')
        ->and($broadcast->refresh()->only(['subject', 'body']))->toBe(['subject' => 'Saved', 'body' => 'Saved body']);
});

it('shows HTML written into the body as the text it is, and drops a link that is not to an address', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    $response = actingAs($user)->postJson(route('broadcasts.preview', $broadcast), ['body' => 'Hi <script>alert(1)</script> [x](javascript:alert(1))'])->assertOk();

    expect($response->json('html'))
        ->toContain('&lt;script&gt;alert(1)&lt;/script&gt;')
        ->not->toContain('<script')
        ->not->toContain('javascript:');
});

it('lets a member look', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->postJson(route('broadcasts.preview', $broadcast))->assertOk();
});

it("does not show another team's broadcast", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->postJson(route('broadcasts.preview', EmailBroadcastEloquentModel::factory()->create()))
        ->assertNotFound();
});

it('requires authentication', function (): void {
    postJson(route('broadcasts.preview', EmailBroadcastEloquentModel::factory()->create()))->assertUnauthorized();
});
