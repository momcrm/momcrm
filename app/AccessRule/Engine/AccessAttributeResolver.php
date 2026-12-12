<?php

declare(strict_types=1);

namespace App\AccessRule\Engine;

use App\AccessRule\AccessAttributeEnum;
use App\AccessRule\AccessAudienceEnum;
use App\Asset\Asset;
use App\Choice\LabelTargetEnum;
use App\Customer\Customer;
use App\Group\Group;
use App\Group\GroupRoleEnum;
use App\Invoice\Invoice;
use App\Project\Project;
use App\Record\Record;
use App\Shared\RequestMemo;
use App\Shared\Table;
use App\Shared\Types;
use App\Ticket\Ticket;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Mom\Data\AbstractData;

/**
 * Reads an attribute's value for an access decision. Returns null when there
 * is nothing to read, such as a record attribute while creating a record.
 *
 * A record that is there with the attribute left empty, such as a ticket in
 * no group, reads as no values rather than as nothing to read. So "is not"
 * and "is none of" hold for it, as they do for a ticket with no labels: a
 * rule that denies every ticket outside one group denies the ticket that has
 * no group too.
 */
final class AccessAttributeResolver
{
    /**
     * Attributes about the other audience's kind of person read as nothing,
     * so their conditions never hold.
     *
     * @param  AbstractData<covariant Model>|null  $record
     * @return string|array<int, string>|bool|null
     */
    public static function resolve(AccessAttributeEnum $attribute, AccessSubject|ContactAccessSubject $subject, ?AbstractData $record): string|array|bool|null
    {
        if ($subject instanceof ContactAccessSubject) {
            return self::resolveForContact($attribute, $subject, $record);
        }

        if ($attribute->audience() === AccessAudienceEnum::Contact) {
            return null;
        }

        return match ($attribute) {
            AccessAttributeEnum::SubjectTeamRole => $subject->role?->value,
            AccessAttributeEnum::SubjectUser => $subject->userId,
            AccessAttributeEnum::SubjectGroup => $subject->groupIds,
            AccessAttributeEnum::SubjectLeadsGroup => $subject->leadGroupIds,

            AccessAttributeEnum::ProjectSubjectIsLead => $record instanceof Project ? $record->getLeadId()->equalsTo($subject->userId) : null,
            AccessAttributeEnum::ProjectSubjectIsMember => $record instanceof Project ? self::isProjectMember($record->getId()->toString(), $subject->userId) : null,

            AccessAttributeEnum::TicketSubjectIsGroupLead => $record instanceof Ticket
                ? $record->getGroupId()->isNotNull() && self::groupRole($record->getGroupId()->toString(), $subject->userId) === GroupRoleEnum::Lead->value
                : null,
            AccessAttributeEnum::TicketSubjectIsGroupMember => $record instanceof Ticket
                ? $record->getGroupId()->isNotNull() && self::groupRole($record->getGroupId()->toString(), $subject->userId) !== null
                : null,
            AccessAttributeEnum::TicketSubjectIsAssignee => $record instanceof Ticket ? $record->getAssigneeId()->equalsTo($subject->userId) : null,
            AccessAttributeEnum::TicketSubjectIsProjectLead => $record instanceof Ticket
                ? $record->getProjectId()->isNotNull() && self::projectLeadId($record->getProjectId()->toString()) === $subject->userId
                : null,
            AccessAttributeEnum::TicketSubjectIsProjectMember => $record instanceof Ticket
                ? $record->getProjectId()->isNotNull() && self::isProjectMember($record->getProjectId()->toString(), $subject->userId)
                : null,

            AccessAttributeEnum::GroupSubjectIsLead => $record instanceof Group ? self::groupRole($record->getId()->toString(), $subject->userId) === GroupRoleEnum::Lead->value : null,
            AccessAttributeEnum::GroupSubjectIsMember => $record instanceof Group ? self::groupRole($record->getId()->toString(), $subject->userId) !== null : null,
            default => self::resolveRecord($attribute, $record),
        };
    }

    /**
     * @param  AbstractData<covariant Model>|null  $record
     * @return string|array<int, string>|bool|null
     */
    private static function resolveForContact(AccessAttributeEnum $attribute, ContactAccessSubject $subject, ?AbstractData $record): string|array|bool|null
    {
        if ($attribute->audience() === AccessAudienceEnum::Staff) {
            return null;
        }

        return match ($attribute) {
            AccessAttributeEnum::ContactCustomer => $subject->customerId,
            AccessAttributeEnum::ContactCustomerStatus => $subject->customerStatus ?? [],
            AccessAttributeEnum::ContactCustomerType => $subject->customerTypeId ?? [],
            AccessAttributeEnum::ContactIs => $subject->contactId,
            AccessAttributeEnum::ContactIsPrimary => $subject->isPrimary,
            AccessAttributeEnum::ContactReceivesInvoices => $subject->receivesInvoices,
            AccessAttributeEnum::ContactRole => $subject->roleId ?? [],
            AccessAttributeEnum::TicketSubjectIsRequester => $record instanceof Ticket ? $record->getContactId()->equalsTo($subject->contactId) : null,
            default => self::resolveRecord($attribute, $record),
        };
    }

    /**
     * Attributes of the record alone, the same whoever is acting.
     *
     * @param  AbstractData<covariant Model>|null  $record
     * @return string|array<int, string>|bool|null
     */
    private static function resolveRecord(AccessAttributeEnum $attribute, ?AbstractData $record): string|array|bool|null
    {
        return match ($attribute) {
            AccessAttributeEnum::ProjectStatus => $record instanceof Project ? $record->getStatus()->toNullableString() ?? [] : null,
            AccessAttributeEnum::ProjectVisibility => $record instanceof Project ? $record->getVisibility()->toNullableString() ?? [] : null,
            AccessAttributeEnum::ProjectGroup => $record instanceof Project ? $record->getGroupId()->toNullableString() ?? [] : null,
            AccessAttributeEnum::ProjectLabel => $record instanceof Project ? self::labelIds(LabelTargetEnum::Project, $record->getId()->toString()) : null,
            AccessAttributeEnum::ProjectIsArchived => $record instanceof Project ? $record->getArchivedAt()->isNotNull() : null,
            AccessAttributeEnum::TicketStatus => $record instanceof Ticket ? $record->getStatusId()->toNullableString() ?? [] : null,
            AccessAttributeEnum::TicketPriority => $record instanceof Ticket ? $record->getPriorityId()->toNullableString() ?? [] : null,
            AccessAttributeEnum::TicketType => $record instanceof Ticket ? $record->getTypeId()->toNullableString() ?? [] : null,
            AccessAttributeEnum::TicketGroup => $record instanceof Ticket ? $record->getGroupId()->toNullableString() ?? [] : null,
            AccessAttributeEnum::TicketProject => $record instanceof Ticket ? $record->getProjectId()->toNullableString() ?? [] : null,
            AccessAttributeEnum::TicketLabel => $record instanceof Ticket ? self::labelIds(LabelTargetEnum::Ticket, $record->getId()->toString()) : null,
            AccessAttributeEnum::TicketIsArchived => $record instanceof Ticket ? $record->getArchivedAt()->isNotNull() : null,
            AccessAttributeEnum::AssetLabel => $record instanceof Asset ? self::labelIds(LabelTargetEnum::Asset, $record->getId()->toString()) : null,
            AccessAttributeEnum::CustomerStatus => $record instanceof Customer ? $record->getStatus()->toNullableString() ?? [] : null,
            AccessAttributeEnum::InvoiceStatus => $record instanceof Invoice ? $record->getStatus()->toNullableString() ?? [] : null,
            AccessAttributeEnum::RecordObject => $record instanceof Record ? $record->getObjectId()->toNullableString() ?? [] : null,
            default => null,
        };
    }

    private static function isProjectMember(string $projectId, string $userId): bool
    {
        return RequestMemo::remember("access-project-member.{$projectId}.{$userId}", fn (): bool => DB::table(Table::ProjectUser->value)
            ->where('project_id', $projectId)
            ->where('user_id', $userId)
            ->exists());
    }

    private static function projectLeadId(string $projectId): ?string
    {
        return RequestMemo::remember("access-project-lead.{$projectId}", function () use ($projectId): ?string {
            $leadId = DB::table(Table::Projects->value)->where('id', $projectId)->value('lead_id');

            return is_string($leadId) ? $leadId : null;
        });
    }

    /**
     * @return list<string>
     */
    private static function labelIds(LabelTargetEnum $target, string $recordId): array
    {
        return Types::stringList(RequestMemo::remember("access-labels.{$target->value}.{$recordId}", fn (): array => $target->labelIds($recordId)));
    }

    private static function groupRole(string $groupId, string $userId): ?string
    {
        return RequestMemo::remember("access-group-role.{$groupId}.{$userId}", function () use ($groupId, $userId): ?string {
            $role = DB::table(Table::GroupUser->value)->where('group_id', $groupId)->where('user_id', $userId)->value('role');

            return is_string($role) ? $role : null;
        });
    }
}
