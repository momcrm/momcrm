<?php

declare(strict_types=1);

namespace App\Service\Controllers;

use App\Customer\Actions\FindCustomer;
use App\Rate\Actions\FindRate;
use App\Rate\Properties\BillingPeriodInMonths;
use App\Service\ServiceLifecycleEnum;
use App\Service\ServiceListPage;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Every customer's services in one list, as Amphora's company services
 * table: search, filter by status, rate, customer and auto-renew, sort, and
 * pick several for a bulk change. Archived services show only when asked for.
 */
final class ListServicesController
{
    public function __invoke(Request $request): Response
    {
        $teamId = (string) $request->user()?->current_team_id;

        return Inertia::render('services/index', [
            ...ServiceListPage::props($request, $teamId),
            'statuses' => ServiceLifecycleEnum::options(),
            'rates' => FindRate::listForTeam($teamId, withArchived: true)->toSummaries(),
            'customers' => FindCustomer::optionsForTeam($teamId),
            'billingPeriods' => BillingPeriodInMonths::ALLOWED,
        ]);
    }
}
