<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('adds an email to the end of the sequence', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->active()->create(['team_id' => $user->current_team_id]);
    EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    EmailSequenceStepEloquentModel::factory()->create();

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->post(route('sequences.steps.store', $sequence), ['delay_minutes' => 2880, 'subject' => 'Still there?', 'body' => 'Hi {{first_name}}'])
        ->assertRedirect(route('sequences.show', $sequence))
        ->assertSessionHasNoErrors();

    $step = EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->where('email_sequence_id', $sequence->id)->where('position', 1)->sole();

    expect($step->only(['team_id', 'delay_minutes', 'subject', 'body']))->toBe(['team_id' => $user->current_team_id, 'delay_minutes' => 2880, 'subject' => 'Still there?', 'body' => 'Hi {{first_name}}']);
});

it('refuses an email that is not written or waits too long', function (array $data, string $field, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->post(route('sequences.steps.store', $sequence), ['delay_minutes' => 0, 'subject' => 'Hello', 'body' => 'Hi', ...$data])
        ->assertSessionHasErrors([$field => $message]);

    expect(EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
})->with([
    'no subject' => [['subject' => ''], 'subject', 'Give the email a subject.'],
    'no body' => [['body' => ' '], 'body', 'Write the email first.'],
    'a wait below nought' => [['delay_minutes' => -1], 'delay_minutes', 'Say how long to wait, up to a year.'],
    'a wait over a year' => [['delay_minutes' => 525601], 'delay_minutes', 'Say how long to wait, up to a year.'],
    'no wait given' => [['delay_minutes' => null], 'delay_minutes', 'Say how long to wait, up to a year.'],
]);

it('is for owners and admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->post(route('sequences.steps.store', $sequence), ['delay_minutes' => 0, 'subject' => 'Hello', 'body' => 'Hi'])->assertForbidden();

    expect(EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it("does not add to another team's sequence", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('sequences.steps.store', EmailSequenceEloquentModel::factory()->create()), ['delay_minutes' => 0, 'subject' => 'Hello', 'body' => 'Hi'])
        ->assertNotFound();

    expect(EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('requires authentication', function (): void {
    post(route('sequences.steps.store', EmailSequenceEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
