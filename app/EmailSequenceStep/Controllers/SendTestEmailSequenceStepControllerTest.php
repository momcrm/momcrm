<?php

declare(strict_types=1);

use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('emails the step to whoever asks, with a made-up person in its merge fields and nothing tracked', function (): void {
    Mail::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'ada@crm.test']);
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['name' => 'Bright Spark']);
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'reply_to' => 'sales@brightspark.test']);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create(['subject' => 'Hello {{first_name}}', 'body' => 'Hi {{name}}, see [our site](https://example.com).']);

    actingAs($user)
        ->from(route('sequences.show', $sequence))
        ->post(route('sequences.steps.test', [$sequence, $step]))
        ->assertRedirect(route('sequences.show', $sequence))
        ->assertSessionHasNoErrors();

    Mail::assertSentCount(1);
    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('ada@crm.test')
        && $mail->hasSubject('[Test] Hello Alex')
        && $mail->hasReplyTo('sales@brightspark.test')
        && $mail->sender === 'Bright Spark'
        && $mail->oneClickUrl === null
        && str_contains($mail->email->html, 'Hi Alex Morgan, see')
        && str_contains($mail->email->html, 'href="https://example.com"')
        && ! str_contains($mail->email->html, '/e/o/'));

    expect(EmailSequenceMemberEloquentModel::query()->count())->toBe(0)
        ->and(EmailSequenceSendEloquentModel::query()->count())->toBe(0);
});

it('sends no test when marketing emails are turned off', function (): void {
    Mail::fake();
    config(['marketing.broadcasts.enabled' => false]);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create();

    actingAs($user)
        ->post(route('sequences.steps.test', [$sequence, $step]))
        ->assertSessionHasErrors(['sequence' => 'Marketing emails are turned off on this installation.']);

    Mail::assertNothingSent();
});

it('is for owners and admins', function (): void {
    Mail::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $sequence = EmailSequenceEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create();

    actingAs($member)->post(route('sequences.steps.test', [$sequence, $step]))->assertForbidden();

    Mail::assertNothingSent();
});

it("does not send a test of another team's step", function (): void {
    Mail::fake();
    $step = EmailSequenceStepEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('sequences.steps.test', [$step->email_sequence_id, $step]))
        ->assertNotFound();

    Mail::assertNothingSent();
});

it('requires authentication', function (): void {
    $step = EmailSequenceStepEloquentModel::factory()->create();

    post(route('sequences.steps.test', [$step->email_sequence_id, $step]))->assertRedirect(route('login'));
});
