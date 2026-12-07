<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\Rate\Actions\FindRate;
use App\Service\Actions\FindService;
use App\Service\ServiceFormOptions;
use App\Service\ServiceLifecycleEnum;
use App\Service\ServiceListPage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's services tab: their services as a record table, with what
 * the Add service dialog offers. Archived services are left out unless the
 * Archived status is picked.
 */
final class ListCustomerServicesController
{
    /**
     * @throws CouldNotFindCustomer
     */
    public function __invoke(Request $request, string $customer): Response
    {
        $workspace = CustomerWorkspace::open($request, $customer);

        return Inertia::render('customers/workspace/services', [
            ...$workspace->props($request),
            ...ServiceListPage::props($request, $workspace->teamId, $workspace->customerId()),
            'archivedCount' => FindService::countArchivedForCustomer($workspace->customerId(), $workspace->teamId),
            'statuses' => ServiceLifecycleEnum::options(),
            'rates' => FindRate::listForTeam($workspace->teamId, withArchived: true)->toSummaries(),
            'serviceForm' => ServiceFormOptions::for($workspace->customerId(), $workspace->teamId),
        ]);
    }
}
