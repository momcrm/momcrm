<?php

declare(strict_types=1);

use App\EmailScore\EmailScoreEloquentModel;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequenceMember\Actions\FindEmailSequenceMember;
use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStepCondition;
use App\EmailSequenceStep\EmailSequenceStepConditionEnum;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;

/**
 * Whether a second step with this condition, about the sequence's first
 * step or a score of ten, is for someone the first step came to this way.
 *
 * @param  array<string, mixed>|null  $send  How the first step went for them; null when it never came to them.
 */
function conditionHolds(EmailSequenceStepConditionEnum $condition, ?array $send, int $score = 0): bool
{
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    $first = EmailSequenceStepEloquentModel::factory()->of($sequence, 0)->create();
    $second = EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->onlyIf($condition, $condition->needsStep() ? $first : null, $condition->needsScore() ? 10 : null)->create();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['email' => 'ada@acme.test', 'position' => 1]);

    if ($send !== null) {
        EmailSequenceSendEloquentModel::factory()->of($first, $member)->create($send);
    }

    if ($score > 0) {
        EmailScoreEloquentModel::factory()->create(['team_id' => $sequence->team_id, 'email' => 'ada@acme.test', 'score' => $score]);
        // Another team's score for the address says nothing here.
        EmailScoreEloquentModel::factory()->create(['email' => 'ada@acme.test', 'score' => 1000]);
    }

    return EmailSequenceStepCondition::holds(
        FindEmailSequenceStep::byIdForSequence($second->id, $sequence->id),
        FindEmailSequenceMember::byIdForSequence($member->id, $sequence->id),
    );
}

it('is for everyone when it has no condition', function (): void {
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence)->create();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create();

    expect(EmailSequenceStepCondition::holds(
        FindEmailSequenceStep::byIdForSequence($step->id, $sequence->id),
        FindEmailSequenceMember::byIdForSequence($member->id, $sequence->id),
    ))->toBeTrue();
});

it('goes by whether an earlier email was opened or a link in it followed', function (EmailSequenceStepConditionEnum $condition, array $send, bool $holds): void {
    expect(conditionHolds($condition, $send))->toBe($holds);
})->with([
    'opened, and they opened it' => [EmailSequenceStepConditionEnum::Opened, ['opened_at' => '2026-12-24 09:00:00'], true],
    'opened, and they did not' => [EmailSequenceStepConditionEnum::Opened, [], false],
    'did not open, and they did not' => [EmailSequenceStepConditionEnum::NotOpened, [], true],
    'did not open, and they opened it' => [EmailSequenceStepConditionEnum::NotOpened, ['opened_at' => '2026-12-24 09:00:00'], false],
    'followed a link, and they did' => [EmailSequenceStepConditionEnum::Clicked, ['opened_at' => '2026-12-24 09:00:00', 'clicked_at' => '2026-12-24 09:01:00'], true],
    'followed a link, and they only opened it' => [EmailSequenceStepConditionEnum::Clicked, ['opened_at' => '2026-12-24 09:00:00'], false],
    'followed no link, and they only opened it' => [EmailSequenceStepConditionEnum::NotClicked, ['opened_at' => '2026-12-24 09:00:00'], true],
    'followed no link, and they followed one' => [EmailSequenceStepConditionEnum::NotClicked, ['clicked_at' => '2026-12-24 09:01:00'], false],
]);

it('holds for nobody the earlier email never went to', function (EmailSequenceStepConditionEnum $condition, ?array $send): void {
    expect(conditionHolds($condition, $send))->toBeFalse();
})->with([
    EmailSequenceStepConditionEnum::Opened,
    EmailSequenceStepConditionEnum::NotOpened,
    EmailSequenceStepConditionEnum::Clicked,
    EmailSequenceStepConditionEnum::NotClicked,
])->with([
    'it never came to them' => [null],
    'they passed it by' => [['status' => 'skipped', 'sent_at' => null]],
    'the mail server would not take it' => [['status' => 'failed', 'sent_at' => null]],
]);

it('goes by the email score of the address', function (EmailSequenceStepConditionEnum $condition, int $score, bool $holds): void {
    expect(conditionHolds($condition, null, $score))->toBe($holds);
})->with([
    'at least ten, with ten' => [EmailSequenceStepConditionEnum::ScoreAtLeast, 10, true],
    'at least ten, with nine' => [EmailSequenceStepConditionEnum::ScoreAtLeast, 9, false],
    'at least ten, with none' => [EmailSequenceStepConditionEnum::ScoreAtLeast, 0, false],
    'below ten, with nine' => [EmailSequenceStepConditionEnum::ScoreBelow, 9, true],
    'below ten, with none' => [EmailSequenceStepConditionEnum::ScoreBelow, 0, true],
    'below ten, with ten' => [EmailSequenceStepConditionEnum::ScoreBelow, 10, false],
]);

it('holds for nobody when the earlier email it was about is gone', function (): void {
    $sequence = EmailSequenceEloquentModel::factory()->active()->create();
    $step = EmailSequenceStepEloquentModel::factory()->of($sequence, 1)->onlyIf(EmailSequenceStepConditionEnum::NotOpened)->create();
    $member = EmailSequenceMemberEloquentModel::factory()->of($sequence)->create(['position' => 1]);

    expect(EmailSequenceStepCondition::holds(
        FindEmailSequenceStep::byIdForSequence($step->id, $sequence->id),
        FindEmailSequenceMember::byIdForSequence($member->id, $sequence->id),
    ))->toBeFalse();
});
