<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\Customer\CustomerBillingTypeEnum;
use App\Customer\CustomerListFilters;
use App\Customer\CustomerStatusEnum;
use App\CustomField\Actions\FindCustomField;
use App\CustomField\CustomFieldQuery;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Invoice\Actions\FindInvoice;
use App\Payment\Actions\FindPayment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

final class ListCustomersController
{
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;
        $fields = FindCustomField::listForTeam($teamId, CustomFieldTargetEnum::Customer);
        $filters = CustomerListFilters::fromRequest($request, $fields);
        $sort = $request->string('sort')->toString();
        $sort = array_key_exists($sort, FindCustomer::SORTS) || CustomFieldQuery::sortField($sort, $fields)->isNotNull() ? $sort : 'name';
        $direction = $request->query('direction') === 'desc' ? 'desc' : 'asc';

        $customers = FindCustomer::paginateForTeam($teamId, $filters->search, $filters->typeId, $filters->billingType, $filters->status, customFields: $filters->customFields, sort: $sort, direction: $direction);
        $labels = CustomFieldRelationLabels::for(
            $teamId,
            CustomFieldTargetEnum::Customer,
            ...array_map(fn (Customer $customer): array => $customer->getCustomFields()->toValues(), $customers->items()),
        );
        $customerIds = $customers->getCollection()
            ->map(fn (Customer $customer): string => $customer->getId()->toString())
            ->all();
        $balances = FindInvoice::balancesForCustomers($teamId, $customerIds);
        $credit = FindPayment::creditForCustomers($teamId, array_values($customerIds));

        return Inertia::render('customers/index', [
            'customers' => $customers->through(fn (Customer $customer): array => [
                ...$customer->toSummary(),
                'custom_field_labels' => CustomFieldRelationLabels::only($labels, $customer->getCustomFields()->toValues()),
                'contacts_count' => $customer->getContactsCount()->toInteger(),
                'services_count' => $customer->getServicesCount()->toInteger(),
                'balance_in_cents' => $balances[$customer->getId()->toString()]['balance_in_cents'] ?? 0,
                'credit_in_cents' => $credit[$customer->getId()->toString()] ?? 0,
                'created_at' => $customer->getCreatedAt()->toNullableCarbon()?->toIso8601String(),
                'updated_at' => $customer->getUpdatedAt()->toNullableCarbon()?->toIso8601String(),
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Customer, $customer),
            ]),
            'filters' => [
                ...$filters->toArray(),
                'sort' => $sort,
                'direction' => $direction,
            ],
            'billingTypes' => CustomerBillingTypeEnum::options(),
            'statuses' => CustomerStatusEnum::options(),
            'can' => ['import' => Gate::allows('import', Customer::class)],
        ]);
    }
}
