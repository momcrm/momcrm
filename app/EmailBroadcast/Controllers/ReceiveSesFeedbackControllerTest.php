<?php

declare(strict_types=1);

use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Team\TeamEloquentModel;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;

use function Pest\Laravel\call;

const SES_TOPIC = 'arn:aws:sns:us-east-1:123456789012:marketing';
const SNS_CERTIFICATE = 'https://sns.us-east-1.amazonaws.com/SimpleNotificationService-abc.pem';
const SNS_SUBSCRIBE = 'https://sns.us-east-1.amazonaws.com/?Action=ConfirmSubscription&Token=t';

/**
 * Posts a message the way SNS does, signed with the key whose certificate
 * the test serves. Anything in `$forged` is changed after signing.
 *
 * @param  array<string, string>  $fields
 * @param  array<string, string>  $forged
 */
function postFromSns(array $fields, array $forged = [], int $version = 2): TestResponse
{
    $fields = [
        'Type' => 'Notification',
        'MessageId' => 'm-1',
        'TopicArn' => SES_TOPIC,
        'Timestamp' => '2026-12-24T09:00:00.000Z',
        ...$fields,
    ];
    ksort($fields);

    $text = '';

    foreach ($fields as $name => $value) {
        $text .= "{$name}\n{$value}\n";
    }

    openssl_sign($text, $signature, test()->snsKey, $version === 1 ? OPENSSL_ALGO_SHA1 : OPENSSL_ALGO_SHA256);

    return call('POST', route('email-broadcasts.ses-feedback'), server: ['CONTENT_TYPE' => 'text/plain; charset=UTF-8'], content: (string) json_encode([
        ...$fields,
        'Signature' => base64_encode($signature),
        'SignatureVersion' => (string) $version,
        'SigningCertURL' => SNS_CERTIFICATE,
        ...$forged,
    ]));
}

/**
 * @param  array<string, mixed>  $details
 */
function sesEvent(string $type, array $details, ?string $teamId, ?string $recipientId = null): string
{
    return (string) json_encode([
        'eventType' => $type,
        'mail' => ['messageId' => 'x', 'tags' => ['ses:configuration-set' => ['marketing'], ...$teamId === null ? [] : ['team' => [$teamId]], ...$recipientId === null ? [] : ['recipient' => [$recipientId]]]],
        mb_strtolower($type) => $details,
    ]);
}

function hardBounce(string $email, ?string $teamId, string $type = 'Permanent', ?string $recipientId = null): string
{
    return sesEvent('Bounce', ['bounceType' => $type, 'bouncedRecipients' => [['emailAddress' => $email]]], $teamId, $recipientId);
}

beforeEach(function (): void {
    config(['marketing.ses.topic_arn' => SES_TOPIC]);

    $key = openssl_pkey_new(['private_key_bits' => 2048]);
    $request = openssl_csr_new(['commonName' => 'sns.amazonaws.com'], $key);
    openssl_x509_export(openssl_csr_sign($request, null, $key, 1), $certificate);
    $this->snsKey = $key;

    Http::preventStrayRequests();
    Http::fake([
        SNS_CERTIFICATE => Http::response($certificate),
        'https://sns.us-east-1.amazonaws.com/?*' => Http::response('<ok/>'),
    ]);
});

it('unsubscribes an address that bounced for good, from the team that sent the email only', function (int $version): void {
    $team = TeamEloquentModel::factory()->create();
    $other = EmailPreferenceEloquentModel::factory()->subscribed()->create(['email' => 'gone@acme.test']);

    postFromSns(['Message' => hardBounce('Gone@acme.test', $team->id)], version: $version)->assertNoContent();

    expect(EmailPreferenceEloquentModel::query()->where('team_id', $team->id)->sole()->only(['email', 'status', 'source']))
        ->toBe(['email' => 'gone@acme.test', 'status' => 'unsubscribed', 'source' => 'bounce'])
        ->and($other->refresh()->status)->toBe('subscribed');
})->with([1, 2]);

it('takes a spam complaint as the person\'s own word, over what the team recorded', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed(EmailPreferenceSourceEnum::Staff)->create(['email' => 'ada@acme.test']);

    postFromSns(['Message' => sesEvent('Complaint', ['complainedRecipients' => [['emailAddress' => 'ada@acme.test']], 'complaintFeedbackType' => 'abuse'], $preference->team_id)])->assertNoContent();

    expect($preference->refresh()->source)->toBe('complaint');
});

it('leaves someone who unsubscribed themselves as they are when their address bounces', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['email' => 'ada@acme.test']);

    postFromSns(['Message' => hardBounce('ada@acme.test', $preference->team_id)])->assertNoContent();

    expect($preference->refresh()->source)->toBe('person');
});

it('changes nothing for a report that is no reason to stop', function (Closure $message): void {
    $preference = EmailPreferenceEloquentModel::factory()->subscribed()->create(['email' => 'ada@acme.test']);

    postFromSns(['Message' => $message($preference->team_id)])->assertNoContent();

    expect($preference->refresh()->status)->toBe('subscribed')
        ->and(EmailPreferenceEloquentModel::query()->count())->toBe(1);
})->with([
    'a full mailbox' => [fn (string $teamId): string => hardBounce('ada@acme.test', $teamId, 'Transient')],
    'not spam after all' => [fn (string $teamId): string => sesEvent('Complaint', ['complainedRecipients' => [['emailAddress' => 'ada@acme.test']], 'complaintFeedbackType' => 'not-spam'], $teamId)],
    'an email with no team' => [fn (string $teamId): string => hardBounce('ada@acme.test', null)],
    'a team that is not an id' => [fn (string $teamId): string => hardBounce('ada@acme.test', 'nope')],
    'a team that is gone' => [fn (string $teamId): string => hardBounce('ada@acme.test', '019b0000-0000-7000-8000-000000000000')],
    'the text SES sends to try the topic' => [fn (string $teamId): string => 'Successfully validated SNS topic for Amazon SES event publishing.'],
]);

it('shows on the broadcast which email bounced or was reported as spam', function (): void {
    [$gone, $other] = EmailBroadcastRecipientEloquentModel::factory()->sent()->count(2)->create();
    $complaint = sesEvent('Complaint', ['complainedRecipients' => [['emailAddress' => $gone->email]]], $gone->team_id, $gone->id);

    postFromSns(['Message' => hardBounce($gone->email, $gone->team_id, recipientId: $gone->id)])->assertNoContent();

    expect($gone->refresh()->only(['status', 'feedback']))->toBe(['status' => 'sent', 'feedback' => 'bounced'])
        ->and($other->refresh()->feedback)->toBeNull();

    postFromSns(['Message' => $complaint])->assertNoContent();
    postFromSns(['Message' => hardBounce($gone->email, $gone->team_id, recipientId: $gone->id)])->assertNoContent();

    expect($gone->refresh()->feedback)->toBe('complained');
});

it('shows on the sequence which email bounced or was reported as spam', function (): void {
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    [$gone, $other] = array_map(
        fn () => EmailSequenceSendEloquentModel::factory()->of($step, EmailSequenceMemberEloquentModel::factory()->of($sequence)->create())->create(),
        [1, 2],
    );
    $complaint = sesEvent('Complaint', ['complainedRecipients' => [['emailAddress' => 'ada@acme.test']]], $gone->team_id, $gone->id);

    postFromSns(['Message' => hardBounce('ada@acme.test', TeamEloquentModel::factory()->create()->id, recipientId: $gone->id)])->assertNoContent();

    expect($gone->refresh()->feedback)->toBeNull();

    postFromSns(['Message' => hardBounce('ada@acme.test', $gone->team_id, recipientId: $gone->id)])->assertNoContent();

    expect($gone->refresh()->only(['status', 'feedback']))->toBe(['status' => 'sent', 'feedback' => 'bounced'])
        ->and($other->refresh()->feedback)->toBeNull();

    postFromSns(['Message' => $complaint])->assertNoContent();
    postFromSns(['Message' => hardBounce('ada@acme.test', $gone->team_id, recipientId: $gone->id)])->assertNoContent();

    expect($gone->refresh()->feedback)->toBe('complained');
});

it('leaves a broadcast as it is for a passing bounce, or a recipient that is not the team\'s', function (Closure $message): void {
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->sent()->create();

    postFromSns(['Message' => $message($recipient)])->assertNoContent();

    expect($recipient->refresh()->feedback)->toBeNull();
})->with([
    'a full mailbox' => [fn (EmailBroadcastRecipientEloquentModel $recipient): string => hardBounce($recipient->email, $recipient->team_id, 'Transient', $recipient->id)],
    'another team' => [fn (EmailBroadcastRecipientEloquentModel $recipient): string => hardBounce($recipient->email, TeamEloquentModel::factory()->create()->id, recipientId: $recipient->id)],
    'a recipient that is not an id' => [fn (EmailBroadcastRecipientEloquentModel $recipient): string => hardBounce($recipient->email, $recipient->team_id, recipientId: 'nope')],
]);

it('believes nothing that Amazon did not sign or that is about another topic', function (array $fields, array $forged): void {
    $team = TeamEloquentModel::factory()->create();

    postFromSns(['Message' => hardBounce('ada@acme.test', $team->id), ...$fields], $forged)->assertNotFound();

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(0);
})->with([
    'changed after signing' => [[], ['Timestamp' => '2026-12-25T09:00:00.000Z']],
    'another topic' => [['TopicArn' => 'arn:aws:sns:us-east-1:999999999999:marketing'], []],
    'a certificate from elsewhere' => [[], ['SigningCertURL' => 'https://sns.us-east-1.amazonaws.com.evil.test/a.pem']],
    'a certificate not over HTTPS' => [[], ['SigningCertURL' => 'http://sns.us-east-1.amazonaws.com/a.pem']],
    'no signature' => [[], ['Signature' => '']],
    'an unknown type' => [['Type' => 'Other'], []],
]);

it('is not there while no topic is set, whatever is posted', function (string $body): void {
    config(['marketing.ses.topic_arn' => null]);

    call('POST', route('email-broadcasts.ses-feedback'), content: $body)->assertNotFound();
})->with(['', '[1]', '{}', '"text"']);

it('confirms the subscription to its own topic', function (): void {
    postFromSns(['Type' => 'SubscriptionConfirmation', 'Message' => 'You have chosen to subscribe', 'SubscribeURL' => SNS_SUBSCRIBE, 'Token' => 't'])->assertNoContent();

    Http::assertSent(fn ($request): bool => $request->url() === SNS_SUBSCRIBE);
});
