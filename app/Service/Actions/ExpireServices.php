<?php

declare(strict_types=1);

namespace App\Service\Actions;

use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\Customer\CustomerBillingTypeEnum;
use App\Customer\CustomerStatusEnum;
use App\Invoice\Billing\CustomerBillingLines;
use App\Rate\Actions\FindRate;
use App\Service\Properties\ArchivedAt;
use App\Service\Properties\EndsOn;
use App\Service\Properties\Status;
use App\Service\Properties\TeamId;
use App\Service\Service;
use App\Service\ServiceBillingPeriod;
use App\Service\ServiceEloquentModel;
use App\Service\ServiceStatusEnum;
use App\Team\Actions\FindTeam;
use App\Team\Scopes\CurrentTeamScope;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Deals with services whose expiry date has passed by the day (the expiry
 * date is their last day), in every team that is not suspended. Runs daily.
 *
 * One that renews by itself has its expiry date moved forward by its billing
 * period, as many times as it takes to no longer have passed, and carries on
 * being billed. One that doesn't is turned off, as "Turn off" does, but only
 * once every period it is billed for up to its expiry date has been billed:
 * on an invoice that wasn't voided, or waiting from Single Service Billing
 * (CustomerBillingLines::nextForService). Until then it is left on for the
 * next billing run, or someone billing it by hand, to bill what it owes, and a
 * later run turns it off. Billing already leaves out its periods starting after
 * its expiry date, so it is never billed for them while it is still on. What a
 * customer the monthly run doesn't bill (excluded or inactive) would owe
 * doesn't keep a service on, as nothing would ever bill it.
 *
 * Running it again changes nothing new: renewed services no longer have
 * passed their expiry date, turned off ones are no longer active, and ones
 * still owing are looked at again. A suspended team's services are left alone
 * until it is reactivated.
 */
final readonly class ExpireServices
{
    public function __construct(
        private CarbonImmutable $day,
    ) {}

    /**
     * @return array{renewed: int, turned_off: int, left_on: int}
     */
    public function __invoke(): array
    {
        $services = Service::collect($this->expiredServices(), 'fromEloquentModel');
        $rates = FindRate::byIds(array_values(array_unique(array_filter($services->map(fn (Service $service): ?string => $service->getRateId()->toNullableString())->all()))));
        $customers = FindCustomer::byIdsForTeams(array_values(array_unique($services->map(fn (Service $service): string => $service->getCustomerId()->toString())->all())));
        $result = ['renewed' => 0, 'turned_off' => 0, 'left_on' => 0];

        foreach ($services as $service) {
            if ($service->getAutoRenew()->toBoolean()) {
                $rate = $rates[$service->getRateId()->toNullableString() ?? ''] ?? null;
                UpdateService::fromService($service->setEndsOn(ServiceBillingPeriod::renewedExpiry($service, $rate, $this->day)->toDateString()));
                $result['renewed']++;

                continue;
            }

            if ($this->stillOwes($service, $customers[$service->getCustomerId()->toString()] ?? null)) {
                $result['left_on']++;

                continue;
            }

            DB::transaction(fn (): Service => ChangeServiceStatus::deactivate($service));
            $result['turned_off']++;
        }

        return $result;
    }

    /**
     * Whether a period of the service starting by the day, and by its expiry
     * date, is still to be billed to a customer the monthly run bills.
     */
    private function stillOwes(Service $service, ?Customer $customer): bool
    {
        if ($customer === null
            || $customer->getStatus()->toEnum() !== CustomerStatusEnum::Active
            || ! in_array($customer->getBillingType()->toEnum(), [CustomerBillingTypeEnum::Automatic, CustomerBillingTypeEnum::Manual], true)
            || $service->getRateId()->isNull()) {
            return false;
        }

        return CustomerBillingLines::nextForService($service, $customer->getCurrency()->toEnum(), $this->day) !== null;
    }

    /**
     * @return array{renewed: int, turned_off: int, left_on: int}
     */
    public static function on(CarbonImmutable $day): array
    {
        return new self($day->startOfDay())->handle();
    }

    /**
     * @return array{renewed: int, turned_off: int, left_on: int}
     */
    public function handle(): array
    {
        return $this->__invoke();
    }

    /**
     * @return array{renewed: int, turned_off: int, left_on: int}
     */
    public function execute(): array
    {
        return $this->__invoke();
    }

    /**
     * Active services, not archived, of teams that are not suspended, whose
     * expiry date is before the day.
     *
     * @return list<ServiceEloquentModel>
     */
    private function expiredServices(): array
    {
        return array_values(ServiceEloquentModel::query()
            ->withoutGlobalScope(CurrentTeamScope::class)
            ->whereNotIn(TeamId::getDatabaseTableColumnName(), FindTeam::suspendedIds())
            ->where(Status::getDatabaseTableColumnName(), ServiceStatusEnum::Active->value)
            ->whereNull(ArchivedAt::getDatabaseTableColumnName())
            ->whereNotNull(EndsOn::getDatabaseTableColumnName())
            ->whereDate(EndsOn::getDatabaseTableColumnName(), '<', $this->day->toDateString())
            ->orderBy(EndsOn::getDatabaseTableColumnName())
            ->get()
            ->all());
    }
}
