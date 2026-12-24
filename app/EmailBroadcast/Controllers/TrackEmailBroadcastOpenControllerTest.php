<?php

declare(strict_types=1);

use App\EmailBroadcastRecipient\EmailBroadcastRecipientEloquentModel;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use Illuminate\Support\Facades\Date;

use function Pest\Laravel\get;

it('keeps that the email was opened and answers with a picture', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $recipient = EmailBroadcastRecipientEloquentModel::factory()->sent()->create();

    $response = get(route('email-broadcasts.open', $recipient->token))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('image/gif')
        ->and($response->headers->get('Cache-Control'))->toContain('no-store')
        ->and($recipient->refresh()->opens)->toBe(1)
        ->and($recipient->opened_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');

    Date::setTestNow('2026-12-25 09:00:00');
    get(route('email-broadcasts.open', $recipient->token))->assertOk();

    // The first opening is the one kept; later ones are only counted.
    expect($recipient->refresh()->opens)->toBe(2)
        ->and($recipient->opened_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
});

it('answers with the same picture for a token nobody has', function (): void {
    $response = get(route('email-broadcasts.open', str_repeat('a', 40)))->assertOk();

    expect($response->headers->get('Content-Type'))->toBe('image/gif');
});

it('keeps that an email of a sequence was opened', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $member = EmailSequenceMemberEloquentModel::factory()->create();
    $step = EmailSequenceStepEloquentModel::factory()->create(['email_sequence_id' => $member->email_sequence_id]);
    $send = EmailSequenceSendEloquentModel::factory()->of($step, $member)->create();

    get(route('email-broadcasts.open', $send->token))->assertOk();
    get(route('email-broadcasts.open', $send->token))->assertOk();

    expect($send->refresh()->opens)->toBe(2)
        ->and($send->opened_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
});
