import { Head } from '@inertiajs/react';
import { useState } from 'react';
import CreateAssetDialog from '@/components/assets/create-asset-dialog';
import AssetSheet from '@/components/assets/asset-sheet';
import type { OpenedAsset } from '@/components/assets/asset-sheet';
import type { AssetLogs } from '@/components/assets/asset-logs';
import RecordList from '@/components/customers/record-list';
import { TabHeader } from '@/components/customers/workspace-tab';
import EmptyState from '@/components/empty-state';
import { LabelChips } from '@/components/labels';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { assets as assetsTab } from '@/routes/customers';
import type { Asset, CustomerWorkspace, Location, Option } from '@/types';

export default function CustomerAssets({
    workspace,
    assets,
    locations,
    statuses,
    opened,
    assetLogs,
}: {
    workspace: CustomerWorkspace;
    assets: Asset[];
    locations: Location[];
    statuses: Option[];
    /** The asset open in its sheet, from `?asset=`. */
    opened: OpenedAsset | null;
    /** The open asset's change history, sent when its Logs tab asks. */
    assetLogs?: AssetLogs;
}) {
    const { customer } = workspace;
    useWorkspaceBreadcrumbs(customer, {
        title: 'Assets',
        href: assetsTab(customer.id),
    });
    const [isAdding, setIsAdding] = useState(
        () =>
            typeof window !== 'undefined' &&
            new URLSearchParams(window.location.search).has('new'),
    );
    const add = (
        <Button variant="outline" size="sm" onClick={() => setIsAdding(true)}>
            Add asset
        </Button>
    );

    return (
        <>
            <Head title={`${customer.name} · Assets`} />
            <TabHeader
                title="Assets"
                description="The devices and equipment you look after."
                action={assets.length > 0 && add}
            />
            {assets.length > 0 ? (
                <RecordList
                    preserveScroll
                    items={assets.map((asset) => ({
                        id: asset.id,
                        href: assetsTab(customer.id, {
                            query: { asset: asset.id },
                        }).url,
                        title: asset.name,
                        detail: [
                            asset.serial_number,
                            locations.find(
                                (location) => location.id === asset.location_id,
                            )?.name,
                        ]
                            .filter(Boolean)
                            .join(' · '),
                        badge: (
                            <span className="flex items-center gap-1.5">
                                <LabelChips
                                    labels={asset.labels ?? []}
                                    className="hidden flex-nowrap sm:flex"
                                />
                                {asset.status === 'retired' && (
                                    <Badge variant="secondary">Retired</Badge>
                                )}
                            </span>
                        ),
                    }))}
                />
            ) : (
                <EmptyState
                    title="No assets recorded"
                    description={`Track the devices and equipment you look after for ${customer.name}.`}
                    action={add}
                />
            )}
            <CreateAssetDialog
                customer={customer}
                locations={locations}
                open={isAdding}
                onOpenChange={setIsAdding}
            />
            {opened && (
                <AssetSheet
                    key={opened.asset.id}
                    customer={customer}
                    opened={opened}
                    logs={assetLogs}
                    statuses={statuses}
                    locations={locations}
                />
            )}
        </>
    );
}
