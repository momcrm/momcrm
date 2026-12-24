<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

/**
 * Saves a sequence as it now is.
 */
final readonly class UpdateEmailSequence
{
    public function __construct(
        private EmailSequence $sequence,
    ) {}

    public function __invoke(): EmailSequence
    {
        $model = EmailSequenceEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->sequence->getId()->toString());

        if ($model === null) {
            return $this->sequence;
        }

        $model->update($this->sequence->forDatabaseUpdate());

        return EmailSequence::fromEloquentModel($model->refresh());
    }

    public static function fromEmailSequence(EmailSequence $sequence): EmailSequence
    {
        return new self($sequence)->handle();
    }

    public function handle(): EmailSequence
    {
        return $this->__invoke();
    }

    public function execute(): EmailSequence
    {
        return $this->__invoke();
    }
}
