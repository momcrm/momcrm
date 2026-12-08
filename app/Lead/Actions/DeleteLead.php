<?php

declare(strict_types=1);

namespace App\Lead\Actions;

use App\AccessRule\Actions\PruneDeletedRecordsFromAccessRules;
use App\Attachment\Actions\DeleteAttachments;
use App\Lead\Lead;
use App\Lead\LeadEloquentModel;
use App\Note\Actions\DeleteNotes;
use App\Shared\MorphMapKeyEnum;
use App\Task\Actions\DeleteTasks;
use App\Team\Scopes\CurrentTeamScope;

/**
 * Deletes a lead with its comments, files, tasks and notes.
 */
final readonly class DeleteLead
{
    public function __construct(
        private Lead $lead,
    ) {}

    public function __invoke(): void
    {
        DeleteAttachments::for(MorphMapKeyEnum::Lead, $this->lead->getId()->toString());
        DeleteTasks::for(MorphMapKeyEnum::Lead, $this->lead->getId()->toString());
        DeleteNotes::for(MorphMapKeyEnum::Lead, $this->lead->getId()->toString());

        LeadEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->find($this->lead->getId()->toString())
            ?->delete();

        PruneDeletedRecordsFromAccessRules::forTeam($this->lead->getTeamId()->toString());
    }

    public static function fromLead(Lead $lead): void
    {
        new self($lead)->handle();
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
