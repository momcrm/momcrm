<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Asset\Actions\FindAsset;
use App\Asset\Asset;
use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Location\Actions\FindLocation;
use App\Location\Exceptions\CouldNotFindLocation;
use App\Location\Location;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's locations tab. With `?location=` it also sends that
 * location's details for its sheet.
 */
final class ListCustomerLocationsController
{
    /**
     * @throws CouldNotFindCustomer
     * @throws CouldNotFindLocation
     */
    public function __invoke(Request $request, string $customer): Response
    {
        $workspace = CustomerWorkspace::open($request, $customer);
        $opened = $request->query('location');

        return Inertia::render('customers/workspace/locations', [
            ...$workspace->props($request),
            'locations' => FindLocation::forCustomer($workspace->customerId(), $workspace->teamId)
                ->map(fn (Location $location): array => $location->toSummary())
                ->values()
                ->all(),
            ...(is_string($opened) ? self::opened($request, $workspace, $opened) : ['opened' => null]),
        ]);
    }

    /**
     * The location open in its sheet, the assets kept there, what links to it
     * and what may be done with it.
     *
     * @return array{opened: array<string, mixed>, customFieldLabels: array<string, string>}
     *
     * @throws CouldNotFindLocation
     */
    private static function opened(Request $request, CustomerWorkspace $workspace, string $locationId): array
    {
        $location = FindLocation::byIdForTeam($locationId, $workspace->teamId);

        if ($location->isNull() || ! $location->getCustomerId()->equalsTo($workspace->customerId())) {
            throw CouldNotFindLocation::notFound();
        }

        return [
            'opened' => [
                'location' => $location->toSummary(),
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Location, $location),
                'assets' => FindAsset::forCustomer($workspace->customerId(), $workspace->teamId)
                    ->filter(fn (Asset $asset): bool => $asset->getLocationId()->equalsTo($locationId))
                    ->map(fn (Asset $asset): array => $asset->toSummary())
                    ->values()
                    ->all(),
                'linkedRecords' => FindLinkedRecords::to($workspace->teamId, $workspace->userId, CustomFieldRelationEnum::Location, $locationId),
                'dates' => [
                    'created_at' => $location->getCreatedAt()->toNullableISOString(),
                    'updated_at' => $location->getUpdatedAt()->toNullableISOString(),
                ],
            ],
            'customFieldLabels' => CustomFieldRelationLabels::for($workspace->teamId, CustomFieldTargetEnum::Location, $location->getCustomFields()->toValues()),
        ];
    }
}
