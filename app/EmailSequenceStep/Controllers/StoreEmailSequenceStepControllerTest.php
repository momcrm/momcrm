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

it('adds an email only for those who did something with an earlier one, or by their score', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();

    actingAs($user)
        // What the other kind of condition would need is not kept.
        ->post(route('sequences.steps.store', $sequence), ['delay_minutes' => 60, 'subject' => 'Nudge', 'body' => 'Hi', 'condition' => 'not_opened', 'condition_step_id' => $first->id, 'condition_score' => 50])
        ->assertSessionHasNoErrors();
    actingAs($user)
        ->post(route('sequences.steps.store', $sequence), ['delay_minutes' => 60, 'subject' => 'Offer', 'body' => 'Hi', 'condition' => 'score_at_least', 'condition_step_id' => $first->id, 'condition_score' => 10])
        ->assertSessionHasNoErrors();

    $steps = EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->where('email_sequence_id', $sequence->id)->orderBy('position')->get();

    expect($steps[1]->only(['subject', 'condition', 'condition_step_id', 'condition_score']))->toBe(['subject' => 'Nudge', 'condition' => 'not_opened', 'condition_step_id' => $first->id, 'condition_score' => null])
        ->and($steps[2]->only(['subject', 'condition', 'condition_step_id', 'condition_score']))->toBe(['subject' => 'Offer', 'condition' => 'score_at_least', 'condition_step_id' => null, 'condition_score' => 10]);
});

it('refuses a condition that makes no sense', function (Closure $data, string $field, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();

    actingAs($user)
        ->post(route('sequences.steps.store', $sequence), ['delay_minutes' => 0, 'subject' => 'Hello', 'body' => 'Hi', ...$data($first)])
        ->assertSessionHasErrors([$field => $message]);

    expect(EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->where('email_sequence_id', $sequence->id)->count())->toBe(1);
})->with([
    'one nobody knows' => [fn (): array => ['condition' => 'replied'], 'condition', 'Pick who the email goes to.'],
    'no earlier email picked' => [fn (): array => ['condition' => 'opened'], 'condition_step_id', 'Pick the earlier email it depends on.'],
    "another sequence's email" => [fn (): array => ['condition' => 'clicked', 'condition_step_id' => EmailSequenceStepEloquentModel::factory()->create()->id], 'condition_step_id', 'Pick an email that comes before this one.'],
    'no score given' => [fn (): array => ['condition' => 'score_below'], 'condition_score', 'Give a score from 1 to 100000.'],
    'a score of nought' => [fn (): array => ['condition' => 'score_at_least', 'condition_score' => 0], 'condition_score', 'Give a score from 1 to 100000.'],
]);

it('lets the first email depend on a score but not on an earlier email', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->post(route('sequences.steps.store', $sequence), ['delay_minutes' => 0, 'subject' => 'Hello', 'body' => 'Hi', 'condition' => 'score_below', 'condition_score' => 3])
        ->assertSessionHasNoErrors();

    expect(EmailSequenceStepEloquentModel::query()->withoutGlobalScopes()->sole()->only(['condition', 'condition_score']))->toBe(['condition' => 'score_below', 'condition_score' => 3]);
});
