<?php

declare(strict_types=1);

namespace App\Asset\Controllers;

use App\Asset\Actions\FindAsset;
use App\Asset\Exceptions\CouldNotFindAsset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Assets are edited in a sheet on their customer's Assets tab, so this opens
 * that tab with the asset's sheet showing.
 */
final class EditAssetController
{
    /**
     * @throws CouldNotFindAsset
     */
    public function __invoke(Request $request, string $asset): RedirectResponse
    {
        $found = FindAsset::byIdForTeam($asset, $request->user()?->current_team_id);

        if ($found->isNull()) {
            throw CouldNotFindAsset::notFound();
        }

        return to_route('customers.assets', [$found->getCustomerId()->toString(), 'asset' => $found->getId()->toString()]);
    }
}
