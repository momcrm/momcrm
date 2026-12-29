<?php

declare(strict_types=1);

use App\EmailBroadcast\Actions\SendEmailBroadcastBatch;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Mail\EmailBroadcastMail;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailSequence\Actions\FindEmailSequence;
use App\EmailSequence\Actions\SendEmailSequenceBatch;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Team\Actions\FindTeam;
use App\User\UserEloquentModel;
use Aws\Command;
use Aws\CommandInterface;
use Aws\MockHandler;
use Aws\Result;
use Aws\SesV2\Exception\SesV2Exception;
use Aws\SesV2\SesV2Client;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\actingAs;

const SES_IDENTITY = 'arn:aws:ses:eu-west-1:123456789012:identity/mail.crm.test';

/**
 * Stands in for Amazon SES: answers with these in turn, and keeps what it
 * was asked in the array returned.
 *
 * @return ArrayObject<int, array{string, array<string, mixed>}>
 */
function fakeSes(Result|string ...$answers): ArrayObject
{
    $asked = new ArrayObject;
    $handler = new MockHandler;

    foreach ($answers as $answer) {
        $handler->append(function (CommandInterface $command) use ($asked, $answer): Result|SesV2Exception {
            $asked->append([$command->getName(), array_diff_key($command->toArray(), ['@http' => 1, '@context' => 1])]);

            return $answer instanceof Result ? $answer : new SesV2Exception($answer, new Command($command->getName()), ['code' => $answer]);
        });
    }

    app()->instance(SesV2Client::class, new SesV2Client([
        'version' => 'latest', 'region' => 'eu-west-1', 'credentials' => ['key' => 'k', 'secret' => 's'], 'retries' => 0, 'handler' => $handler,
    ]));

    return $asked;
}

function tenantIs(string $status): Result
{
    return new Result(['Tenant' => ['SendingStatus' => $status]]);
}

beforeEach(function (): void {
    Mail::fake();
    config(['marketing.ses' => ['configuration_set' => 'marketing', 'topic_arn' => null, 'identity_arn' => SES_IDENTITY, 'key' => 'k', 'secret' => 's']]);
});

it("makes a team's tenant before its first emails go, and only looks at it after that", function (): void {
    $broadcast = EmailBroadcastEloquentModel::factory()->sending()->create();
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create();
    $name = "team-{$broadcast->team_id}";
    $asked = fakeSes(new Result, 'AlreadyExistsException', new Result, tenantIs('ENABLED'), tenantIs('REINSTATED'));

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(1);

    Mail::assertSent(EmailBroadcastMail::class, function (EmailBroadcastMail $mail) use ($broadcast, $recipient, $name): bool {
        $headers = $mail->headers()->text;

        return $headers['X-SES-CONFIGURATION-SET'] === 'marketing'
            && $headers['X-SES-MESSAGE-TAGS'] === "team={$broadcast->team_id}, recipient={$recipient->id}"
            && $headers['X-SES-TENANT'] === $name
            && isset($headers['List-Unsubscribe'], $headers['List-Unsubscribe-Post']);
    });

    $next = EmailBroadcastEloquentModel::factory()->sending()->create(['team_id' => $broadcast->team_id]);
    EmailBroadcastRecipientEloquentModel::factory()->of($next)->create();

    expect(SendEmailBroadcastBatch::forBroadcast($next->id))->toBe(1)
        ->and($asked->getArrayCopy())->toBe([
            ['CreateTenant', ['TenantName' => $name]],
            ['CreateTenantResourceAssociation', ['TenantName' => $name, 'ResourceArn' => SES_IDENTITY]],
            ['CreateTenantResourceAssociation', ['TenantName' => $name, 'ResourceArn' => 'arn:aws:ses:eu-west-1:123456789012:configuration-set/marketing']],
            ['GetTenant', ['TenantName' => $name]],
            ['GetTenant', ['TenantName' => $name]],
        ]);
});

it("keeps a team's emails waiting while its tenant is paused or SES cannot be asked", function (array $answers): void {
    Exceptions::fake();
    $broadcast = EmailBroadcastEloquentModel::factory()->sending()->create();
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create();
    fakeSes(...$answers);

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(0)
        ->and($recipient->refresh()->status)->toBe('pending')
        ->and($broadcast->refresh()->status)->toBe('sending');

    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();
    fakeSes(...$answers);

    expect(SendEmailSequenceBatch::forSequence(FindEmailSequence::byId($sequence->id), FindTeam::byId($sequence->team_id)))->toBe(0)
        ->and($member->refresh()->position)->toBe(0);

    Mail::assertNothingSent();
})->with([
    'paused' => [fn (): array => [new Result, new Result, new Result, tenantIs('DISABLED')]],
    'cannot be asked' => [fn (): array => ['TooManyRequestsException']],
]);

it('says so when a test cannot go', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $draft = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'subject' => 'Offers', 'body' => 'Hello']);
    fakeSes(new Result, new Result, new Result, tenantIs('DISABLED'));

    actingAs($user)->post(route('broadcasts.test', $draft))->assertSessionHasErrors('broadcast');

    Mail::assertNothingSent();
});

it('asks SES nothing, and tells it nothing, when it is not set up', function (): void {
    config(['marketing.ses' => ['configuration_set' => null, 'topic_arn' => null, 'identity_arn' => null, 'key' => null, 'secret' => null]]);
    $asked = fakeSes();
    $broadcast = EmailBroadcastEloquentModel::factory()->sending()->create();
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create();

    expect(SendEmailBroadcastBatch::forBroadcast($broadcast->id))->toBe(1)
        ->and($asked)->toHaveCount(0);

    Mail::assertSent(EmailBroadcastMail::class, fn (EmailBroadcastMail $mail): bool => array_keys($mail->headers()->text) === ['List-Unsubscribe', 'List-Unsubscribe-Post']);
});
