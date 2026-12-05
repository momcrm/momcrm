<?php

declare(strict_types=1);

namespace App\SlaPolicy\Actions;

use App\Customer\CustomerEloquentModel;
use App\Customer\Properties\SlaPolicyId as CustomerSlaPolicyId;
use App\Customer\Properties\TeamId as CustomerTeamId;
use App\Shared\Types;
use App\SlaPolicy\Properties\Id;
use App\SlaPolicy\Properties\IsDefault;
use App\SlaPolicy\Properties\Name;
use App\SlaPolicy\Properties\TeamId;
use App\SlaPolicy\SlaPolicy;
use App\SlaPolicy\SlaPolicyCollection;
use App\SlaPolicy\SlaPolicyEloquentModel;
use Illuminate\Database\Eloquent\Builder;

final class FindSlaPolicy
{
    public static function byIdForTeam(?string $id, ?string $teamId): SlaPolicy
    {
        if ($id === null || $teamId === null) {
            return SlaPolicy::new();
        }

        return SlaPolicy::fromEloquentModel(self::query($teamId)->where(Id::getDatabaseTableColumnName(), $id)->first());
    }

    /**
     * The team's policies, the default first, then by name.
     */
    public static function listForTeam(string $teamId): SlaPolicyCollection
    {
        return SlaPolicy::collect(
            self::query($teamId)
                ->orderByDesc(IsDefault::getDatabaseTableColumnName())
                ->orderBy(Name::getDatabaseTableColumnName())
                ->get()
                ->all(),
            'fromEloquentModel',
        );
    }

    /**
     * The policy a company's tickets are held to: its own, or else the
     * team's default. Empty when neither is set.
     */
    public static function forCustomer(string $teamId, ?string $customerId): SlaPolicy
    {
        $own = $customerId === null ? null : CustomerEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(CustomerTeamId::getDatabaseTableColumnName(), $teamId)
            ->whereKey($customerId)
            ->value(CustomerSlaPolicyId::getDatabaseTableColumnName());

        $policy = is_string($own) ? self::byIdForTeam($own, $teamId) : SlaPolicy::new();

        if ($policy->isNotNull()) {
            return $policy;
        }

        return SlaPolicy::fromEloquentModel(self::query($teamId)->where(IsDefault::getDatabaseTableColumnName(), true)->first());
    }

    /**
     * The companies held to each policy of the team, by policy id.
     *
     * @return array<string, list<string>>
     */
    public static function customerIdsByPolicy(string $teamId): array
    {
        $byPolicy = [];

        CustomerEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(CustomerTeamId::getDatabaseTableColumnName(), $teamId)
            ->whereNotNull(CustomerSlaPolicyId::getDatabaseTableColumnName())
            ->pluck(CustomerSlaPolicyId::getDatabaseTableColumnName(), 'id')
            ->each(function (mixed $policyId, mixed $customerId) use (&$byPolicy): void {
                $byPolicy[Types::string($policyId)][] = Types::string($customerId);
            });

        return $byPolicy;
    }

    /**
     * @return Builder<SlaPolicyEloquentModel>
     */
    private static function query(string $teamId): Builder
    {
        return SlaPolicyEloquentModel::query()
            ->withoutGlobalScopes()
            ->where(TeamId::getDatabaseTableColumnName(), $teamId);
    }
}
