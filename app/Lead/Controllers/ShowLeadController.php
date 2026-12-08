<?php

declare(strict_types=1);

namespace App\Lead\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Activity\Activity;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityRelationship;
use App\Activity\Properties\SubjectId;
use App\Activity\Properties\SubjectType;
use App\Attachment\Actions\FindAttachment;
use App\Attachment\Attachment;
use App\Comment\Actions\FindComments;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\LeadEmployeesEnum;
use App\Shared\MorphMapKeyEnum;
use App\TeamUser\Actions\FindTeamMembers;
use App\User\UserEloquentModel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One lead's own page: its fields beside what has happened to it, its
 * comments and files, and what links to it.
 */
final class ShowLeadController
{
    /**
     * @throws CouldNotFindLead
     */
    public function __invoke(Request $request, string $lead): Response
    {
        /** @var UserEloquentModel $user */
        $user = $request->user();
        $teamId = (string) $user->current_team_id;
        $found = FindLead::byIdForTeam($lead, $teamId);

        if ($found->isNull()) {
            throw CouldNotFindLead::notFound();
        }

        $leadId = $found->getId()->toString();

        return Inertia::render('leads/show', [
            'lead' => $found->toSummary(),
            'customFieldLabels' => CustomFieldRelationLabels::for($teamId, CustomFieldTargetEnum::Lead, $found->getCustomFields()->toValues()),
            'linkedRecords' => FindLinkedRecords::to($teamId, $user->id, CustomFieldRelationEnum::Lead, $leadId),
            'comments' => FindComments::itemsForLead($leadId, $user),
            'attachments' => FindAttachment::forAttachable(MorphMapKeyEnum::Lead, $leadId)
                ->map(fn (Attachment $attachment): array => FindAttachment::listItem($attachment))
                ->values()
                ->all(),
            'activity' => ActivityEloquentModel::query()
                ->with(ActivityRelationship::Actor->value)
                ->where(SubjectType::getDatabaseTableColumnName(), MorphMapKeyEnum::Lead->value)
                ->where(SubjectId::getDatabaseTableColumnName(), $leadId)
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn (ActivityEloquentModel $activity): array => Activity::fromEloquentModel($activity)->toListItem())
                ->values()
                ->all(),
            'members' => FindTeamMembers::optionsForTeam($teamId),
            'employeeOptions' => LeadEmployeesEnum::options(),
            'attachmentCan' => AccessAbilities::for($user, AccessResourceEnum::Attachment),
            'commentCan' => AccessAbilities::for($user, AccessResourceEnum::Comment),
            'can' => AccessAbilities::for($user, AccessResourceEnum::Lead, $found),
        ]);
    }
}
