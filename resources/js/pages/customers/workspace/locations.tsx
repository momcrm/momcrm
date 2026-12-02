import { Head } from '@inertiajs/react';
import { useState } from 'react';
import RecordList from '@/components/customers/record-list';
import { TabHeader } from '@/components/customers/workspace-tab';
import EmptyState from '@/components/empty-state';
import CreateLocationDialog from '@/components/locations/create-location-dialog';
import LocationSheet from '@/components/locations/location-sheet';
import type { OpenedLocation } from '@/components/locations/location-sheet';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { locations as locationsTab } from '@/routes/customers';
import type { CustomerWorkspace, Location } from '@/types';

export default function CustomerLocations({
    workspace,
    locations,
    opened,
}: {
    workspace: CustomerWorkspace;
    locations: Location[];
    /** The location open in its sheet, from `?location=`. */
    opened: OpenedLocation | null;
}) {
    const { customer } = workspace;
    useWorkspaceBreadcrumbs(customer, {
        title: 'Locations',
        href: locationsTab(customer.id),
    });
    const [isAdding, setIsAdding] = useState(
        () =>
            typeof window !== 'undefined' &&
            new URLSearchParams(window.location.search).has('new'),
    );
    const add = (
        <Button variant="outline" size="sm" onClick={() => setIsAdding(true)}>
            Add location
        </Button>
    );

    return (
        <>
            <Head title={`${customer.name} · Locations`} />
            <TabHeader
                title="Locations"
                description="Offices and sites, so tickets and assets know where they belong."
                action={locations.length > 0 && add}
            />
            {locations.length > 0 ? (
                <RecordList
                    preserveScroll
                    items={locations.map((location) => ({
                        id: location.id,
                        href: locationsTab(customer.id, {
                            query: { location: location.id },
                        }).url,
                        title: location.name,
                        detail: [
                            location.street_one,
                            location.suburb,
                            location.state,
                            location.postcode,
                        ]
                            .filter(Boolean)
                            .join(', '),
                        badge: location.is_primary && (
                            <Badge variant="secondary">Main</Badge>
                        ),
                    }))}
                />
            ) : (
                <EmptyState
                    title={`No locations for ${customer.name}`}
                    description="Add an office or site so tickets and assets know where they belong."
                    action={add}
                />
            )}
            <CreateLocationDialog
                customer={customer}
                open={isAdding}
                onOpenChange={setIsAdding}
            />
            {opened && (
                <LocationSheet
                    key={opened.location.id}
                    customer={customer}
                    opened={opened}
                />
            )}
        </>
    );
}
