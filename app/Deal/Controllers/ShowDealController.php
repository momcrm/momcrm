<?php

declare(strict_types=1);

namespace App\Deal\Controllers;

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
use App\Contact\Actions\FindContact;
use App\Customer\Actions\FindCustomer;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\Actions\FindDeal;
use App\Deal\DealListPage;
use App\Deal\Exceptions\CouldNotFindDeal;
use App\Lead\Actions\FindLead;
use App\Note\Actions\FindNote;
use App\Shared\CurrencyEnum;
use App\Shared\MorphMapKeyEnum;
use App\Task\Actions\FindTask;
use App\Task\TaskPriorityEnum;
use App\Task\TaskStatusEnum;
use App\TeamUser\Actions\FindTeamMembers;
use App\User\UserEloquentModel;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One deal's own page: its fields beside what has happened to it, its
 * comments and files, and what links to it, with what its pickers offer.
 */
final class ShowDealController
{
    /**
     * @throws CouldNotFindDeal
     */
    public function __invoke(Request $request, string $deal): Response
    {
        /** @var UserEloquentModel $user */
        $user = $request->user();
        $teamId = (string) $user->current_team_id;
        $found = FindDeal::byIdForTeam($deal, $teamId);

        if ($found->isNull()) {
            throw CouldNotFindDeal::notFound();
        }

        $dealId = $found->getId()->toString();
        $lead = FindLead::byIdForTeam($found->getLeadId()->toNullableString(), $teamId);

        return Inertia::render('deals/show', [
            'deal' => DealListPage::listItem($found, FindDeal::partyNamesForTeam($teamId, [$found])),
            'lead' => $lead->isNull() ? null : ['id' => $lead->getId()->toString(), 'name' => $lead->getDisplayName()],
            'customFieldLabels' => CustomFieldRelationLabels::for($teamId, CustomFieldTargetEnum::Deal, $found->getCustomFields()->toValues()),
            'linkedRecords' => FindLinkedRecords::to($teamId, $user->id, CustomFieldRelationEnum::Deal, $dealId),
            'comments' => FindComments::itemsForDeal($dealId, $user),
            'attachments' => FindAttachment::forAttachable(MorphMapKeyEnum::Deal, $dealId)
                ->map(fn (Attachment $attachment): array => FindAttachment::listItem($attachment))
                ->values()
                ->all(),
            'activity' => ActivityEloquentModel::query()
                ->with(ActivityRelationship::Actor->value)
                ->where(SubjectType::getDatabaseTableColumnName(), MorphMapKeyEnum::Deal->value)
                ->where(SubjectId::getDatabaseTableColumnName(), $dealId)
                ->latest()
                ->limit(50)
                ->get()
                ->map(fn (ActivityEloquentModel $activity): array => Activity::fromEloquentModel($activity)->toListItem())
                ->values()
                ->all(),
            'members' => FindTeamMembers::optionsForTeam($teamId),
            'customers' => FindCustomer::optionsForTeam($teamId)->values()->all(),
            'contacts' => FindContact::optionsForTeam($teamId)->all(),
            'currencies' => CurrencyEnum::options(),
            'tasks' => FindTask::forSubject(MorphMapKeyEnum::Deal, $dealId, $teamId)->toListItems(),
            'notes' => FindNote::forSubject(MorphMapKeyEnum::Deal, $dealId, $teamId)->toListItems(),
            'taskStatuses' => TaskStatusEnum::options(),
            'taskPriorities' => TaskPriorityEnum::options(),
            'attachmentCan' => AccessAbilities::for($user, AccessResourceEnum::Attachment),
            'commentCan' => AccessAbilities::for($user, AccessResourceEnum::Comment),
            'can' => AccessAbilities::for($user, AccessResourceEnum::Deal, $found),
        ]);
    }
}
