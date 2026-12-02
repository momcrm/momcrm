<?php

declare(strict_types=1);

namespace App\Customer\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\ArticleLink\Actions\FindArticleLink;
use App\ArticleLink\ArticleLinkTargetEnum;
use App\Asset\Actions\FindAsset;
use App\Asset\Asset;
use App\Asset\AssetStatusEnum;
use App\Asset\Exceptions\CouldNotFindAsset;
use App\AuditLog\Actions\FindAuditLogs;
use App\AuditLog\AuditLog;
use App\Customer\CustomerWorkspace;
use App\Customer\Exceptions\CouldNotFindCustomer;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Location\Actions\FindLocation;
use App\Location\Location;
use App\Secret\Actions\FindSecret;
use App\Secret\Secret;
use App\Shared\MorphMapKeyEnum;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The customer's assets tab, with where each one is. With `?asset=` it also
 * sends that asset's details for its sheet, and its change history when the
 * sheet's Logs tab asks for `assetLogs`.
 */
final class ListCustomerAssetsController
{
    /**
     * @throws CouldNotFindCustomer
     * @throws CouldNotFindAsset
     */
    public function __invoke(Request $request, string $customer): Response
    {
        $workspace = CustomerWorkspace::open($request, $customer);
        $opened = $request->query('asset');

        return Inertia::render('customers/workspace/assets', [
            ...$workspace->props($request),
            'assets' => FindAsset::forCustomer($workspace->customerId(), $workspace->teamId)
                ->map(fn (Asset $asset): array => [...$asset->toSummary(), 'labels' => $asset->getLabels()->toDataCollection()->toTags()])
                ->values()
                ->all(),
            'locations' => FindLocation::forCustomer($workspace->customerId(), $workspace->teamId)
                ->map(fn (Location $location): array => $location->toSummary())
                ->values()
                ->all(),
            'statuses' => AssetStatusEnum::options(),
            ...(is_string($opened) ? self::opened($request, $workspace, $opened) : ['opened' => null]),
        ]);
    }

    /**
     * The asset open in its sheet, what is attached to it and what may be done with it.
     *
     * @return array{opened: array<string, mixed>, customFieldLabels: array<string, string>, assetLogs: mixed}
     *
     * @throws CouldNotFindAsset
     */
    private static function opened(Request $request, CustomerWorkspace $workspace, string $assetId): array
    {
        $asset = FindAsset::byIdForTeam($assetId, $workspace->teamId);

        if ($asset->isNull() || ! $asset->getCustomerId()->equalsTo($workspace->customerId())) {
            throw CouldNotFindAsset::notFound();
        }

        return [
            'opened' => [
                'asset' => [...$asset->toSummary(), 'labels' => $asset->getLabels()->toDataCollection()->toTags()],
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Asset, $asset),
                'articles' => FindArticleLink::articlesFor(ArticleLinkTargetEnum::Asset, $assetId, $workspace->teamId, $workspace->userId),
                'linkedRecords' => FindLinkedRecords::to($workspace->teamId, $workspace->userId, CustomFieldRelationEnum::Asset, $assetId),
                'secrets' => FindSecret::forCustomer($workspace->customerId(), $workspace->teamId, $assetId)
                    ->map(fn (Secret $secret): array => $secret->toSummary())
                    ->values()
                    ->all(),
                'dates' => [
                    'created_at' => $asset->getCreatedAt()->toNullableISOString(),
                    'updated_at' => $asset->getUpdatedAt()->toNullableISOString(),
                ],
            ],
            'customFieldLabels' => CustomFieldRelationLabels::for($workspace->teamId, CustomFieldTargetEnum::Asset, $asset->getCustomFields()->toValues()),
            'assetLogs' => Inertia::optional(fn (): array => self::logs($workspace, $assetId)),
        ];
    }

    /**
     * The asset's latest recorded changes, newest first, and how many there are in all.
     *
     * @return array{items: list<array<string, mixed>>, total: int}
     */
    private static function logs(CustomerWorkspace $workspace, string $assetId): array
    {
        $logs = FindAuditLogs::forAuditable($workspace->teamId, MorphMapKeyEnum::Asset, $assetId, pageName: 'logs_page');

        return [
            'items' => array_values(array_map(fn (AuditLog $auditLog): array => $auditLog->toListItem(), $logs->items())),
            'total' => $logs->total(),
        ];
    }
}
