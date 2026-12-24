<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\EmailSequence\Properties\Id;

final readonly class CreateEmailSequence
{
    public function __construct(
        private EmailSequence $sequence,
    ) {}

    public function __invoke(): EmailSequence
    {
        if ($this->sequence->getId()->isNull()) {
            $this->sequence->setId(Id::generate());
        }

        $model = EmailSequenceEloquentModel::query()->create($this->sequence->forDatabaseCreate());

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
