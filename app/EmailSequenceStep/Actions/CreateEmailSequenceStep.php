<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\Actions;

use App\EmailSequenceStep\EmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStepEloquentModel;
use App\EmailSequenceStep\Properties\Id;

final readonly class CreateEmailSequenceStep
{
    public function __construct(
        private EmailSequenceStep $step,
    ) {}

    public function __invoke(): EmailSequenceStep
    {
        if ($this->step->getId()->isNull()) {
            $this->step->setId(Id::generate());
        }

        $model = EmailSequenceStepEloquentModel::query()->create($this->step->forDatabaseCreate());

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
