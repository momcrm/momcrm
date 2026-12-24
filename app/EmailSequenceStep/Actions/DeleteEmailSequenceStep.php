<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Actions;

use App\EmailSequenceStep\EmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\EmailSequenceStep\Properties\Position;
use App\EmailSequenceStep\Properties\SequenceId;
use App\Team\Scopes\CurrentTeamScope;
use Illuminate\Support\Facades\DB;

/**
 * Takes a step out of its sequence and closes the gap, so the steps after
 * it each come one place sooner.
 *
 * People are kept by how many steps they have been through, so this is
 * only right for a step nobody has been sent: whoever asks must check
 * (FindEmailSequenceSend::existsForStep).
 */
final readonly class DeleteEmailSequenceStep
{
    public function __construct(
        private EmailSequenceStep $step,
    ) {}

    public function __invoke(): void
    {
        DB::transaction(function (): void {
            $model = EmailSequenceStepEloquentModel::query()
                ->withoutGlobalScope(CurrentTeamScope::class)
                ->find($this->step->getId()->toString());

            if ($model === null) {
                return;
            }

            $model->delete();

            EmailSequenceStepEloquentModel::query()
                ->withoutGlobalScope(CurrentTeamScope::class)
                ->where(SequenceId::getDatabaseTableColumnName(), $model->email_sequence_id)
                ->where(Position::getDatabaseTableColumnName(), '>', $model->position)
                ->decrement(Position::getDatabaseTableColumnName());
        });
    }

    public static function fromEmailSequenceStep(EmailSequenceStep $step): void
    {
        new self($step)->handle();
    }

    public function handle(): void
    {
        $this->__invoke();
    }

    public function execute(): void
    {
        $this->__invoke();
    }
}
