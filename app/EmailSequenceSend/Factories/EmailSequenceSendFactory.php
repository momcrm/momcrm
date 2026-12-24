<?php

declare(strict_types=1);

namespace App\EmailSequenceSend\Factories;

use App\EmailSequenceMember\EmailSequenceMemberEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendEloquentModel;
use App\EmailSequenceSend\EmailSequenceSendStatusEnum;
use App\EmailSequenceSend\Properties\MemberId;
use App\EmailSequenceSend\Properties\SentAt;
use App\EmailSequenceSend\Properties\SequenceId;
use App\EmailSequenceSend\Properties\Status;
use App\EmailSequenceSend\Properties\StepId;
use App\EmailSequenceSend\Properties\TeamId;
use App\EmailSequenceSend\Properties\Token;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use Illuminate\Database\Eloquent\Factories\Factory;
use LogicException;

/**
 * @extends Factory<EmailSequenceSendEloquentModel>
 */
final class EmailSequenceSendFactory extends Factory
{
    protected $model = EmailSequenceSendEloquentModel::class;

    /**
     * An email that went. It has to be made `of()` a step and the person
     * it went to, which say which sequence and team it is in.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            SequenceId::getDatabaseTableColumnName() => fn (): never => throw new LogicException('Make a send of() a step and a member.'),
            Token::getDatabaseTableColumnName() => Token::generate(),
            Status::getDatabaseTableColumnName() => EmailSequenceSendStatusEnum::Sent->value,
            SentAt::getDatabaseTableColumnName() => now(),
        ];
    }

    public function of(EmailSequenceStepEloquentModel $step, EmailSequenceMemberEloquentModel $member): self
    {
        return $this->state([
            SequenceId::getDatabaseTableColumnName() => $step->email_sequence_id,
            StepId::getDatabaseTableColumnName() => $step->id,
            MemberId::getDatabaseTableColumnName() => $member->id,
            TeamId::getDatabaseTableColumnName() => $step->team_id,
        ]);
    }

    /**
     * Taken to be sent, and never heard of again.
     */
    public function sending(): self
    {
        return $this->state([
            Status::getDatabaseTableColumnName() => EmailSequenceSendStatusEnum::Sending->value,
            SentAt::getDatabaseTableColumnName() => null,
        ]);
    }
}
