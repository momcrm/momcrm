<?php

declare(strict_types=1);

namespace App\EmailSequence\Actions;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceEloquentModel;
use App\Team\Scopes\CurrentTeamScope;

final readonly class DeleteEmailSequence
{
    public function __construct(
        private EmailSequence $sequence,
    ) {}

    public function __invoke(): void
    {
        EmailSequenceEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->sequence->getId()->toString())
            ?->delete();
    }

    public static function fromEmailSequence(EmailSequence $sequence): void
    {
        new self($sequence)->handle();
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
