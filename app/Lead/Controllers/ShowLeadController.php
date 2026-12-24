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
use App\Contact\Actions\FindContact;
use App\Customer\Actions\FindCustomer;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\Actions\FindDeal;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailScore\Actions\FindEmailScore;
use App\Lead\Actions\FindLead;
use App\Lead\Exceptions\CouldNotFindLead;
use App\Lead\Lead;
use App\Lead\LeadEmployeesEnum;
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
            'conversion' => self::conversion($found, $teamId),
            'emailPreference' => FindEmailPreference::forAddress($teamId, $found->getEmail()->toNullableString())->toSummary(),
            'emailScore' => FindEmailScore::forAddress($teamId, $found->getEmail()->toNullableString()),
            'customers' => FindCustomer::optionsForTeam($teamId)->values()->all(),
            'contacts' => FindContact::optionsForTeam($teamId)->all(),
            'currencies' => CurrencyEnum::options(),
            'dealCan' => AccessAbilities::for($user, AccessResourceEnum::Deal),
            'customerCan' => AccessAbilities::for($user, AccessResourceEnum::Customer),
            'contactCan' => AccessAbilities::for($user, AccessResourceEnum::Contact),
            'tasks' => FindTask::forSubject(MorphMapKeyEnum::Lead, $leadId, $teamId)->toListItems(),
            'notes' => FindNote::forSubject(MorphMapKeyEnum::Lead, $leadId, $teamId)->toListItems(),
            'taskStatuses' => TaskStatusEnum::options(),
            'taskPriorities' => TaskPriorityEnum::options(),
            'attachmentCan' => AccessAbilities::for($user, AccessResourceEnum::Attachment),
            'commentCan' => AccessAbilities::for($user, AccessResourceEnum::Comment),
            'can' => AccessAbilities::for($user, AccessResourceEnum::Lead, $found),
        ]);
    }

    /**
     * The deal a converted lead became, or else what converting it would
     * suggest: the company named like the lead's organisation, and the
     * contact with the lead's email address.
     *
     * @return array{deal: ?array{id: string, name: string}, customer: ?array{id: string, name: string}, contact: ?array{id: string, name: string}}
     */
    private static function conversion(Lead $lead, string $teamId): array
    {
        $deal = FindDeal::forLead($lead->getId()->toString(), $teamId);
        $customer = FindCustomer::byNameForTeam($lead->getOrganization()->toNullableString(), $teamId);
        $contact = FindContact::byEmailForTeam($lead->getEmail()->toNullableString(), $teamId);

        return [
            'deal' => $deal->isNull() ? null : ['id' => $deal->getId()->toString(), 'name' => $deal->getDisplayName()],
            'customer' => $customer->isNull() ? null : ['id' => $customer->getId()->toString(), 'name' => $customer->getName()->toString()],
            'contact' => $contact->isNull() ? null : ['id' => $contact->getId()->toString(), 'name' => $contact->getFullName()],
        ];
    }
}
