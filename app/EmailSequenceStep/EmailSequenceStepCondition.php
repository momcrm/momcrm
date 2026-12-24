<?php

declare(strict_types=1);

namespace App\EmailSequenceStep;

use App\EmailScore\Actions\FindEmailScore;
use App\EmailSequenceMember\EmailSequenceMember;
use App\EmailSequenceSend\Actions\FindEmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSend;
use App\EmailSequenceSend\EmailSequenceSendStatusEnum;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\Properties\Condition;
use App\EmailSequenceStep\Properties\ConditionScore;
use App\EmailSequenceStep\Properties\ConditionStepId;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * A step's condition: whether it holds for someone reaching the step, and
 * how one is asked for when a step is written.
 *
 * A condition about an earlier email is about that email having gone to
 * the person. Someone who was never sent it, because they passed it by or
 * the mail server would not take it, neither opened it nor "did not open"
 * it, so no such condition holds for them.
 */
final class EmailSequenceStepCondition
{
    /**
     * Whether the step is for this person, as things stand now. It is
     * asked when the step is due, so a step's wait is how long the person
     * is given to open the earlier email or follow a link in it.
     */
    public static function holds(EmailSequenceStep $step, EmailSequenceMember $member): bool
    {
        $condition = $step->getCondition()->toNullableEnum();

        if ($condition === null) {
            return true;
        }

        return match ($condition) {
            EmailSequenceStepConditionEnum::ScoreAtLeast => self::score($member) >= $step->getConditionScore()->toInteger(),
            EmailSequenceStepConditionEnum::ScoreBelow => self::score($member) < $step->getConditionScore()->toInteger(),
            EmailSequenceStepConditionEnum::Opened => self::wasSent($step, $member)?->getOpenedAt()->toNullableCarbon() !== null,
            EmailSequenceStepConditionEnum::NotOpened => self::wasSent($step, $member)?->getOpenedAt()->isNull() === true,
            EmailSequenceStepConditionEnum::Clicked => self::wasSent($step, $member)?->getClickedAt()->toNullableCarbon() !== null,
            EmailSequenceStepConditionEnum::NotClicked => self::wasSent($step, $member)?->getClickedAt()->isNull() === true,
        };
    }

    private static function score(EmailSequenceMember $member): int
    {
        return FindEmailScore::forAddress($member->getTeamId()->toNullableString(), $member->getEmail()->toNullableString());
    }

    /**
     * The earlier email the step's condition is about, as it went to this
     * person; null when it never did.
     */
    private static function wasSent(EmailSequenceStep $step, EmailSequenceMember $member): ?EmailSequenceSend
    {
        $send = FindEmailSequenceSend::forMemberAndStep($member->getId()->toNullableString(), $step->getConditionStepId()->toNullableString());

        return $send->isNotNull() && $send->getStatus()->toEnum() === EmailSequenceSendStatusEnum::Sent ? $send : null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function rules(): array
    {
        return [
            Condition::getNameForValidation() => ['nullable', 'string', Rule::enum(EmailSequenceStepConditionEnum::class)],
            ConditionStepId::getNameForValidation() => ['nullable', 'uuid', 'required_if:'.Condition::getNameForValidation().','.EmailSequenceStepConditionEnum::aboutStep()],
            ConditionScore::getNameForValidation() => ['nullable', 'integer', 'min:1', 'max:'.ConditionScore::MAX, 'required_if:'.Condition::getNameForValidation().','.EmailSequenceStepConditionEnum::aboutScore()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            Condition::getNameForValidation().'.*' => __('Pick who the email goes to.'),
            ConditionStepId::getNameForValidation().'.*' => __('Pick the earlier email it depends on.'),
            ConditionScore::getNameForValidation().'.*' => __('Give a score from 1 to :max.', ['max' => ConditionScore::MAX]),
        ];
    }

    /**
     * Puts the condition asked for on the step, with only the earlier
     * email or the score it is about. No condition clears all three.
     *
     * @param  array<string, mixed>  $validated
     * @param  int  $position  Where the step comes in its sequence: the email it depends on must come before.
     *
     * @throws ValidationException
     */
    public static function apply(EmailSequenceStep $step, array $validated, int $position): EmailSequenceStep
    {
        $asked = $validated[Condition::getNameForValidation()] ?? null;
        $condition = is_string($asked) ? EmailSequenceStepConditionEnum::tryFrom($asked) : null;

        if ($condition === null) {
            return $step->setCondition(null)->setConditionStepId(null)->setConditionScore(null);
        }

        if ($condition->needsScore()) {
            return $step->setCondition($condition)->setConditionStepId(null)->setConditionScore($validated[ConditionScore::getNameForValidation()] ?? null);
        }

        $earlier = FindEmailSequenceStep::byIdForSequence(
            is_string($validated[ConditionStepId::getNameForValidation()] ?? null) ? $validated[ConditionStepId::getNameForValidation()] : null,
            $step->getSequenceId()->toString(),
        );

        if ($earlier->isNull() || $earlier->getPosition()->toInteger() >= $position) {
            throw ValidationException::withMessages([ConditionStepId::getNameForValidation() => __('Pick an email that comes before this one.')]);
        }

        return $step->setCondition($condition)->setConditionStepId($earlier->getId()->toString())->setConditionScore(null);
    }
}
