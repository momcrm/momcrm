<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

it('shows a subject and body as the email will look', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['name' => 'Bright Spark']);
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    $response = actingAs($user)
        ->postJson(route('sequences.preview', $sequence), ['subject' => 'Hello {{first_name}}', 'body' => "# News\n\nFor {{company}} <script>alert(1)</script>"])
        ->assertOk();

    expect($response->json('subject'))->toBe('Hello Alex')
        ->and($response->json('html'))
        ->toContain('Bright Spark')
        ->toContain('<h1')
        ->toContain('For Acme Pty Ltd')
        ->toContain('Unsubscribe')
        ->not->toContain('<script')
        ->not->toContain('/e/o/');
});

it('shows an empty email for nothing written yet', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    expect(actingAs($user)->postJson(route('sequences.preview', $sequence))->assertOk()->json('subject'))->toBe('');
});

it('lets a member look', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->postJson(route('sequences.preview', $sequence), ['subject' => 'Hi', 'body' => 'There'])->assertOk();
});

it("does not answer for another team's sequence", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->postJson(route('sequences.preview', EmailSequenceEloquentModel::factory()->create()))
        ->assertNotFound();
});

it('requires authentication', function (): void {
    postJson(route('sequences.preview', EmailSequenceEloquentModel::factory()->create()))->assertUnauthorized();
});
