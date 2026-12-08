<?php

declare(strict_types=1);

namespace App\Deal\Actions;

use App\AccessRule\Actions\PruneDeletedRecordsFromAccessRules;
use App\Attachment\Actions\DeleteAttachments;
use App\Deal\Deal;
use App\Deal\DealEloquentModel;
use App\Note\Actions\DeleteNotes;
use App\Shared\MorphMapKeyEnum;
use App\Task\Actions\DeleteTasks;
use App\Team\Scopes\CurrentTeamScope;

/**
 * Deletes a deal with its comments, files, tasks and notes.
 */
final readonly class DeleteDeal
{
    public function __construct(
        private Deal $deal,
    ) {}

    public function __invoke(): void
    {
        DeleteAttachments::for(MorphMapKeyEnum::Deal, $this->deal->getId()->toString());
        DeleteTasks::for(MorphMapKeyEnum::Deal, $this->deal->getId()->toString());
        DeleteNotes::for(MorphMapKeyEnum::Deal, $this->deal->getId()->toString());

        DealEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->deal->getId()->toString())
            ?->delete();

        PruneDeletedRecordsFromAccessRules::forTeam($this->deal->getTeamId()->toString());
    }

    public static function fromDeal(Deal $deal): void
    {
        new self($deal)->handle();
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
