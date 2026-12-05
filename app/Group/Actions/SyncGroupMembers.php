<?php

declare(strict_types=1);

namespace App\Group\Actions;

use App\AuditLog\Actions\SyncAuditedRelation;
use App\Group\GroupEloquentModel;
use App\Group\GroupRoleEnum;

/**
 * Sets a group's members: the lead as its lead, everyone else as a member.
 */
final class SyncGroupMembers
{
    /**
     * @param  array<int, string>  $memberIds
     */
    public static function to(string $groupId, ?string $leadId, array $memberIds): void
    {
        $members = collect($memberIds)
            ->reject(fn (string $id): bool => $id === $leadId)
            ->mapWithKeys(fn (string $id): array => [$id => ['role' => GroupRoleEnum::Member->value]]);

        if ($leadId !== null) {
            $members->put($leadId, ['role' => GroupRoleEnum::Lead->value]);
        }

        $group = GroupEloquentModel::query()->withoutGlobalScopes()->find($groupId);

        if ($group !== null) {
            SyncAuditedRelation::to($group->members(), $members->all(), 'members', 'role');
        }
    }
}
