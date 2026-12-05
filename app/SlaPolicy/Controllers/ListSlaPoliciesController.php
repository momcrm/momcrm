<?php

declare(strict_types=1);

namespace App\SlaPolicy\Controllers;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Customer\Actions\FindCustomer;
use App\SlaPolicy\Actions\FindSlaPolicy;
use App\SlaPolicy\SlaPolicy;
use App\SlaPolicy\SlaPolicyAccess;
use App\Team\Exceptions\CouldNotViewTeam;
use App\WorkSchedule\Actions\FindWorkSchedule;
use App\WorkSchedule\WorkSchedule;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The team's SLA policies, for owners and admins to set: what each times,
 * in which hours, and which companies are held to it.
 */
final class ListSlaPoliciesController
{
    /**
     * @throws CouldNotViewTeam
     */
    public function __invoke(Request $request): Response
    {
        SlaPolicyAccess::authorize($request);
        $teamId = SlaPolicyAccess::team($request)->getId()->toString();
        $customerIds = FindSlaPolicy::customerIdsByPolicy($teamId);

        return Inertia::render('settings/slas', [
            'policies' => FindSlaPolicy::listForTeam($teamId)
                ->map(fn (SlaPolicy $policy): array => $policy->toSummary($customerIds[$policy->getId()->toString()] ?? []))
                ->values()
                ->all(),
            'priorities' => FindChoice::listForTeam($teamId, ChoiceListEnum::TicketPriority)->toSummaries(),
            'workSchedules' => FindWorkSchedule::listForTeam($teamId)
                ->map(fn (WorkSchedule $schedule): array => ['id' => $schedule->getId()->toString(), 'name' => $schedule->getName()->toString()])
                ->values()
                ->all(),
            'customers' => FindCustomer::optionsForTeam($teamId)->values()->all(),
            'timezone' => $request->user()->timezone ?? config('app.timezone'),
        ]);
    }
}
