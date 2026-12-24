<?php

declare(strict_types=1);

use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\Team\TeamEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('emails the draft to whoever asks, with a made-up person in its merge fields and nothing tracked', function (): void {
    Mail::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'ada@crm.test']);
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['name' => 'Bright Spark']);
    $broadcast = EmailBroadcastEloquentModel::factory()->create([
        'team_id' => $user->current_team_id,
        'subject' => 'Hello {{first_name}}',
        'body' => 'Hi {{name}} of {{company}}, see [our site](https://example.com).',
        'reply_to' => 'sales@brightspark.test',
    ]);

    actingAs($user)
        ->from(route('broadcasts.show', $broadcast))
        ->post(route('broadcasts.test', $broadcast))
        ->assertRedirect(route('broadcasts.show', $broadcast))
        ->assertSessionHasNoErrors();

    Mail::assertSentCount(1);
    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => $mail->hasTo('ada@crm.test')
        && $mail->hasSubject('[Test] Hello Alex')
        && $mail->hasReplyTo('sales@brightspark.test')
        && $mail->sender === 'Bright Spark'
        && $mail->oneClickUrl === null
        && str_contains($mail->email->html, 'Hi Alex Morgan of Acme Pty Ltd')
        && str_contains($mail->email->html, 'href="https://example.com"')
        && ! str_contains($mail->email->html, '/e/o/'));

    expect($broadcast->refresh()->status)->toBe('draft')
        ->and(EmailBroadcastRecipientEloquentModel::query()->count())->toBe(0)
        ->and(EmailPreferenceEloquentModel::query()->count())->toBe(0);
});

it('does not send a test of a draft that is not written', function (array $attributes, string $field, string $message): void {
    Mail::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id, ...$attributes]);

    actingAs($user)->post(route('broadcasts.test', $broadcast))->assertSessionHasErrors([$field => $message]);

    Mail::assertNothingSent();
})->with([
    'no subject' => [['subject' => null], 'subject', 'Give the email a subject.'],
    'no body' => [['body' => null], 'body', 'Write the email first.'],
]);

it('sends no test when broadcasts are turned off', function (): void {
    Mail::fake();
    config(['marketing.broadcasts.enabled' => false]);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->post(route('broadcasts.test', $broadcast))->assertSessionHasErrors(['broadcast' => 'Broadcasts are turned off on this installation.']);

    Mail::assertNothingSent();
});

it('is for owners and admins', function (): void {
    Mail::fake();
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam((string) $owner->current_team_id, TeamRoleEnum::Member)->create();
    $broadcast = EmailBroadcastEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->post(route('broadcasts.test', $broadcast))->assertForbidden();

    Mail::assertNothingSent();
});

it("does not send a test of another team's broadcast", function (): void {
    Mail::fake();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('broadcasts.test', EmailBroadcastEloquentModel::factory()->create()))
        ->assertNotFound();

    Mail::assertNothingSent();
});

it('requires authentication', function (): void {
    post(route('broadcasts.test', EmailBroadcastEloquentModel::factory()->create()))->assertRedirect(route('login'));
});
