<?php

declare(strict_types=1);

use App\EmailBroadcast\Actions\SendEmailBroadcastBatch;
use App\EmailBroadcast\EmailBroadcastEloquentModel;
use App\EmailBroadcast\Mail\MarketingMailer;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\actingAs;

/**
 * How many emails went through a mailer.
 */
function emailsThrough(string $mailer): int
{
    $transport = Mail::mailer($mailer)->getSymfonyTransport();

    return $transport instanceof ArrayTransport ? $transport->messages()->count() : 0;
}

beforeEach(function (): void {
    config([
        'mail.default' => 'array',
        'mail.from.address' => 'hello@crm.test',
        'mail.mailers.marketing' => ['transport' => 'array'],
    ]);
});

it('sends a broadcast and its test through the mailer and from the address set for marketing emails', function (): void {
    config(['marketing.mail' => ['mailer' => 'marketing', 'from' => 'news@mail.crm.test']]);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    TeamEloquentModel::query()->whereKey($user->current_team_id)->update(['billing_address' => '1 High St, Perth WA']);
    $draft = EmailBroadcastEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'subject' => 'Offers', 'body' => 'Hello']);
    $broadcast = EmailBroadcastEloquentModel::factory()->sending()->create(['team_id' => $user->current_team_id, 'subject' => 'Offers', 'body' => 'Hello']);
    EmailBroadcastRecipientEloquentModel::factory()->of($broadcast)->create();

    actingAs($user)->post(route('broadcasts.test', $draft))->assertSessionHasNoErrors();
    SendEmailBroadcastBatch::forBroadcast($broadcast->id);

    expect(emailsThrough('marketing'))->toBe(2)
        ->and(emailsThrough('array'))->toBe(0);

    $transport = Mail::mailer('marketing')->getSymfonyTransport();
    assert($transport instanceof ArrayTransport);

    expect($transport->messages()->map(fn ($message): string => $message->getEnvelope()->getSender()->getAddress())->unique()->all())->toBe(['news@mail.crm.test']);
});

it("uses the app's own mailer and address when none are set for marketing emails", function (): void {
    config(['marketing.mail' => ['mailer' => null, 'from' => null]]);

    expect(MarketingMailer::get())->toBe(Mail::mailer('array'))
        ->and(MarketingMailer::fromAddress())->toBe('hello@crm.test');
});
