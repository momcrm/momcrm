<?php

declare(strict_types=1);

use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\Actions\FindEmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\Actions\StartEmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use Illuminate\Support\Facades\Date;

it('takes a step for someone only once, however often it is asked for', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1, 90)->create();
    $model = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();
    // Read once, as two runs at the same moment would each have read them.
    $member = FindEmailSequenceMember::byIdForSequence($model->id, $sequence->id);
    $step = FindEmailSequenceStep::byIdForSequence($first->id, $sequence->id);
    $next = FindEmailSequenceStep::byIdForSequence($second->id, $sequence->id);

    $taken = StartEmailSequenceSend::for($member, $step, $next);
    $again = StartEmailSequenceSend::for($member, $step, $next);

    $send = EmailSequenceSendEloquentModel::query()->sole();

    expect($taken->getId()->toString())->toBe($send->id)
        ->and($again->isNull())->toBeTrue()
        ->and($send->only(['email_sequence_step_id', 'email_sequence_member_id', 'status', 'sent_at']))->toBe(['email_sequence_step_id' => $first->id, 'email_sequence_member_id' => $model->id, 'status' => 'sending', 'sent_at' => null])
        ->and(strlen((string) $send->getRawOriginal('token')))->toBe(40)
        ->and($model->refresh()->only(['status', 'position']))->toBe(['status' => 'active', 'position' => 1])
        ->and($model->next_send_at?->toDateTimeString())->toBe('2026-12-24 10:30:00');
});

it('finishes someone as it takes their last step', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    $only = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $model = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();

    $taken = StartEmailSequenceSend::for(
        FindEmailSequenceMember::byIdForSequence($model->id, $sequence->id),
        FindEmailSequenceStep::byIdForSequence($only->id, $sequence->id),
        EmailSequenceStep::new(),
    );

    expect($taken->isNull())->toBeFalse()
        ->and($model->refresh()->only(['status', 'position', 'next_send_at']))->toBe(['status' => 'finished', 'position' => 1, 'next_send_at' => null])
        ->and($model->finished_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
});

it('takes nothing for someone who was stopped meanwhile', function (): void {
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    $only = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $model = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();
    $member = FindEmailSequenceMember::byIdForSequence($model->id, $sequence->id);
    $model->update(['status' => 'stopped', 'stop_reason' => 'removed']);

    $taken = StartEmailSequenceSend::for($member, FindEmailSequenceStep::byIdForSequence($only->id, $sequence->id), EmailSequenceStep::new());

    expect($taken->isNull())->toBeTrue()
        ->and(EmailSequenceSendEloquentModel::query()->count())->toBe(0)
        ->and($model->refresh()->position)->toBe(0);
});
