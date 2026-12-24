<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Actions;

use App\EmailSequenceStep\EmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

/**
 * Saves a step as it now is.
 */
final readonly class UpdateEmailSequenceStep
{
    public function __construct(
        private EmailSequenceStep $step,
    ) {}

    public function __invoke(): EmailSequenceStep
    {
        $model = EmailSequenceStepEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->step->getId()->toString());

        if ($model === null) {
            return $this->step;
        }

        $model->update($this->step->forDatabaseUpdate());

        return EmailSequenceStep::fromEloquentModel($model->refresh());
    }

    public static function fromEmailSequenceStep(EmailSequenceStep $step): EmailSequenceStep
    {
        return new self($step)->handle();
    }

    public function handle(): EmailSequenceStep
    {
        return $this->__invoke();
    }

    public function execute(): EmailSequenceStep
    {
        return $this->__invoke();
    }
}
