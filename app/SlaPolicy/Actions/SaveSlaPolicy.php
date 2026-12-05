<?php

declare(strict_types=1);

namespace App\SlaPolicy\Actions;

use App\Customer\CustomerEloquentModel;
use App\Customer\Properties\SlaPolicyId as CustomerSlaPolicyId;
use App\Customer\Properties\TeamId as CustomerTeamId;
use App\SlaPolicy\Properties\Id;
use App\SlaPolicy\Properties\IsDefault;
use App\SlaPolicy\Properties\TeamId;
use App\SlaPolicy\SlaPolicy;
use App\SlaPolicy\SlaPolicyEloquentModel;
use Illuminate\Support\Facades\DB;

/**
 * Creates or changes a policy and the companies held to it. A default
 * policy takes the place of the team's last one; companies taken off a
 * policy fall back to the default. Due times already set on tickets stay:
 * a policy applies to tickets as they open or change priority or company.
 */
final readonly class SaveSlaPolicy
{
    /**
     * @param  list<string>  $customerIds
     */
    public function __construct(
        private SlaPolicy $policy,
        private array $customerIds,
    ) {}

    public function __invoke(): SlaPolicy
    {
        return DB::transaction(function (): SlaPolicy {
            $teamId = $this->policy->getTeamId()->toString();

            if ($this->policy->getIsDefault()->toBoolean()) {
                SlaPolicyEloquentModel::query()
                    ->withoutGlobalScopes()
                    ->where(TeamId::getDatabaseTableColumnName(), $teamId)
                    ->where(IsDefault::getDatabaseTableColumnName(), true)
                    ->whereKeyNot($this->policy->getId()->toNullableString() ?? '')
                    ->get()
                    ->each(fn (SlaPolicyEloquentModel $other): bool => $other->update([IsDefault::getDatabaseTableColumnName() => false]));
            }

            if ($this->policy->getId()->isNull()) {
                $this->policy->setId(Id::generate());
                $model = SlaPolicyEloquentModel::query()->create($this->policy->forDatabaseCreate());
            } else {
                $model = SlaPolicyEloquentModel::query()->withoutGlobalScopes()->findOrFail($this->policy->getId()->toString());
                $model->update($this->policy->forDatabaseUpdate());
            }

            $customers = CustomerEloquentModel::query()
                ->withoutGlobalScopes()
                ->where(CustomerTeamId::getDatabaseTableColumnName(), $teamId);

            (clone $customers)
                ->where(CustomerSlaPolicyId::getDatabaseTableColumnName(), $model->id)
                ->whereNotIn('id', $this->customerIds)
                ->update([CustomerSlaPolicyId::getDatabaseTableColumnName() => null]);

            if ($this->customerIds !== []) {
                (clone $customers)
                    ->whereIn('id', $this->customerIds)
                    ->update([CustomerSlaPolicyId::getDatabaseTableColumnName() => $model->id]);
            }

            return SlaPolicy::fromEloquentModel($model->refresh());
        });
    }

    /**
     * @param  list<string>  $customerIds
     */
    public static function fromSlaPolicy(SlaPolicy $policy, array $customerIds): SlaPolicy
    {
        return new self($policy, $customerIds)->handle();
    }

    public function handle(): SlaPolicy
    {
        return $this->__invoke();
    }

    public function execute(): SlaPolicy
    {
        return $this->__invoke();
    }
}
