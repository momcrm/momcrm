import { Form, Link, router } from '@inertiajs/react';
import {
    Check,
    Copy,
    ExternalLink,
    HardDrive,
    LayoutDashboard,
    MapPin,
    Settings,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { SubmitButton } from '@/components/submit-button';
import ConfirmDelete from '@/components/confirm-delete';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import {
    CustomFieldValueView,
    hasCustomFieldValue,
} from '@/components/custom-fields/custom-fields-form';
import LinkedRecords from '@/components/custom-fields/linked-records';
import {
    LocationFields,
    locationAddress,
} from '@/components/locations/location-fields';
import { formatDay } from '@/components/services/service-detail';
import SoftBadge from '@/components/soft-badge';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { cn } from '@/lib/utils';
import DeleteLocationController from '@/actions/App/Location/Controllers/DeleteLocationController';
import UpdateLocationController from '@/actions/App/Location/Controllers/UpdateLocationController';
import {
    assets as assetsTab,
    locations as locationsTab,
    show as showCustomer,
} from '@/routes/customers';
import type {
    Abilities,
    Asset,
    CustomerOption,
    LinkedRecordGroup,
    Location,
} from '@/types';

/**
 * The location open in its sheet, with the assets kept there and what links
 * to it.
 */
export type OpenedLocation = {
    location: Location;
    can: Abilities;
    assets: Asset[];
    /** What points at this location through record-link custom fields. */
    linkedRecords: LinkedRecordGroup[];
    dates: { created_at: string | null; updated_at: string | null };
};

type Detail = { label: string; value: ReactNode };

const FORM_ID = 'edit-location-form';

type Tab = 'overview' | 'assets' | 'settings';

const TABS: Array<{ value: Tab; label: string; icon: LucideIcon }> = [
    { value: 'overview', label: 'Overview', icon: LayoutDashboard },
    { value: 'assets', label: 'Assets', icon: HardDrive },
    { value: 'settings', label: 'Settings', icon: Settings },
];

async function copyAddress(address: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(address);
        toast.success('Address copied.');
    } catch {
        toast.error("Couldn't copy the address.");
    }
}

/**
 * A small uppercase heading over one part of a tab.
 */
function SectionHeading({ title }: { title: string }) {
    return (
        <div className="flex min-h-7 items-center">
            <h3 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                {title}
            </h3>
        </div>
    );
}

/**
 * Where the location is at a glance: its address, with buttons to copy it or
 * open it on a map, whose it is, its custom fields, and the records that link
 * to it.
 */
function LocationOverview({
    customer,
    opened,
}: {
    customer: CustomerOption;
    opened: OpenedLocation;
}) {
    const { location, linkedRecords, dates } = opened;
    const customFields = useCustomFields('location');
    const address = locationAddress(location);

    const details: Detail[] = [
        {
            label: 'Company',
            value: (
                <Link
                    href={showCustomer(customer.id)}
                    className="truncate hover:underline"
                >
                    {customer.name}
                </Link>
            ),
        },
        { label: 'Assets here', value: String(opened.assets.length) },
        ...customFields
            .filter((field) =>
                hasCustomFieldValue(field, location.custom_fields[field.id]),
            )
            .map((field) => ({
                label: field.name,
                value: (
                    <CustomFieldValueView
                        field={field}
                        value={location.custom_fields[field.id]}
                    />
                ),
            })),
        { label: 'Added', value: formatDay(dates.created_at) },
        { label: 'Changed', value: formatDay(dates.updated_at) },
    ];

    return (
        <div className="space-y-5">
            {location.is_primary && (
                <SoftBadge tone="primary">Main location</SoftBadge>
            )}

            <section className="space-y-2">
                <SectionHeading title="Address" />
                {address ? (
                    <div className="space-y-3 rounded-lg border bg-card p-3.5 text-sm">
                        <address className="not-italic">
                            {location.street_one && (
                                <div>{location.street_one}</div>
                            )}
                            {location.street_two && (
                                <div>{location.street_two}</div>
                            )}
                            <div>
                                {[
                                    location.suburb,
                                    location.state,
                                    location.postcode,
                                ]
                                    .filter(Boolean)
                                    .join(' ')}
                            </div>
                            {location.country && <div>{location.country}</div>}
                        </address>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() => void copyAddress(address)}
                            >
                                <Copy />
                                Copy address
                            </Button>
                            <Button variant="outline" size="sm" asChild>
                                <a
                                    href={`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(address)}`}
                                    target="_blank"
                                    rel="noreferrer"
                                >
                                    <ExternalLink />
                                    Open in Maps
                                </a>
                            </Button>
                        </div>
                    </div>
                ) : (
                    <p className="text-sm text-muted-foreground">
                        No address yet.
                    </p>
                )}
            </section>

            <section className="space-y-2">
                <SectionHeading title="Details" />
                <dl className="grid gap-x-6 gap-y-3 rounded-lg border bg-card p-3.5 text-sm sm:grid-cols-2">
                    {details.map((detail) => (
                        <div key={detail.label} className="min-w-0">
                            <dt className="text-xs text-muted-foreground">
                                {detail.label}
                            </dt>
                            <dd className="mt-0.5 flex min-h-6 items-center truncate">
                                {detail.value || '—'}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>

            <LinkedRecords groups={linkedRecords} />
        </div>
    );
}

/**
 * The devices and equipment kept at the location. Each opens in its own sheet
 * on the company's Assets tab.
 */
function LocationAssets({
    customerId,
    assets,
}: {
    customerId: string;
    assets: Asset[];
}) {
    return (
        <section className="space-y-2">
            <SectionHeading title="Assets here" />
            {assets.length > 0 ? (
                <ul className="divide-y rounded-lg border bg-card">
                    {assets.map((asset) => (
                        <li key={asset.id}>
                            <Link
                                href={
                                    assetsTab(customerId, {
                                        query: { asset: asset.id },
                                    }).url
                                }
                                className="flex h-10 items-center gap-2.5 px-3 text-sm hover:bg-muted/50"
                            >
                                <HardDrive className="size-4 shrink-0 text-subtle-foreground" />
                                <span className="truncate">{asset.name}</span>
                                {asset.serial_number && (
                                    <span className="truncate font-mono text-xs text-muted-foreground">
                                        {asset.serial_number}
                                    </span>
                                )}
                                {asset.status === 'retired' && (
                                    <Badge
                                        variant="secondary"
                                        className="ml-auto"
                                    >
                                        Retired
                                    </Badge>
                                )}
                            </Link>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No assets are kept here. Choose this location on an asset to
                    list it.
                </p>
            )}
        </section>
    );
}

/**
 * A location in a sheet beside its customer's Locations tab, in tabs: an
 * overview of it, the assets kept there, and its settings, where it is edited
 * or deleted. Closing goes back to the tab.
 */
export default function LocationSheet({
    customer,
    opened,
}: {
    customer: CustomerOption;
    opened: OpenedLocation;
}) {
    const { location, can } = opened;
    const canManage = Boolean(can.update || can.delete);
    const tabs = TABS.filter((tab) => tab.value !== 'settings' || canManage);
    const counts: Partial<Record<Tab, number>> = {
        assets: opened.assets.length,
    };
    const [isOpen, setIsOpen] = useState(true);
    const [tab, setTab] = useState<Tab>('overview');
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const close = () => {
        setIsOpen(false);
        router.get(locationsTab(customer.id).url, {}, { preserveScroll: true });
    };

    return (
        <>
            <Sheet open={isOpen} onOpenChange={(open) => !open && close()}>
                <SheetContent
                    className="w-full gap-0 bg-card p-0 sm:max-w-[34rem]"
                    resizable
                    widthStorageKey="location-sheet-width"
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();
                        (event.currentTarget as HTMLElement | null)?.focus();
                    }}
                >
                    <div className="shrink-0 space-y-0.5 px-5 pt-4 pr-12">
                        <SheetTitle className="flex min-w-0 items-center gap-2 text-title leading-[1.45]">
                            <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-muted text-soft-foreground">
                                <MapPin className="size-3.5" />
                            </span>
                            <span className="truncate">{location.name}</span>
                        </SheetTitle>
                        <SheetDescription className="truncate pl-8 text-ui text-soft-foreground">
                            {location.suburb
                                ? `Location · ${location.suburb}`
                                : 'Location'}
                        </SheetDescription>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Location"
                        className="mt-4 flex shrink-0 gap-4 overflow-x-auto px-5 text-sm shadow-[inset_0_-1px_0_var(--border)]"
                    >
                        {tabs.map(({ value, label, icon: Icon }) => (
                            <button
                                key={value}
                                type="button"
                                role="tab"
                                id={`location-tab-${value}`}
                                aria-selected={tab === value}
                                aria-controls="location-tab-panel"
                                onClick={() => setTab(value)}
                                className={cn(
                                    'flex shrink-0 items-center gap-1.5 border-b-2 pb-2 transition-colors outline-none focus-visible:text-foreground',
                                    tab === value
                                        ? 'border-foreground font-medium text-foreground'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <Icon className="size-3.5" />
                                {label}
                                {(counts[value] ?? 0) > 0 && (
                                    <span className="text-xs font-normal text-subtle-foreground tabular-nums">
                                        {counts[value]}
                                    </span>
                                )}
                            </button>
                        ))}
                    </div>

                    <div
                        id="location-tab-panel"
                        role="tabpanel"
                        aria-labelledby={`location-tab-${tab}`}
                        className="min-h-0 flex-1 overflow-y-auto px-5 py-4"
                    >
                        {tab === 'overview' && (
                            <LocationOverview
                                customer={customer}
                                opened={opened}
                            />
                        )}
                        {tab === 'assets' && (
                            <LocationAssets
                                customerId={customer.id}
                                assets={opened.assets}
                            />
                        )}
                        {tab === 'settings' && (
                            <div className="space-y-8">
                                {can.update && (
                                    <Form
                                        {...UpdateLocationController.form(
                                            location.id,
                                        )}
                                        id={FORM_ID}
                                        options={{
                                            preserveScroll: true,
                                            preserveState: true,
                                        }}
                                        onStart={() => setIsSaving(true)}
                                        onFinish={() => setIsSaving(false)}
                                    >
                                        {({ errors }) => (
                                            <LocationFields
                                                location={location}
                                                errors={errors}
                                            />
                                        )}
                                    </Form>
                                )}
                                {can.delete && (
                                    <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-destructive/30 px-3.5 py-3">
                                        <div className="min-w-0">
                                            <h3 className="text-sm font-medium">
                                                Delete location
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                Takes it off this company for
                                                good.
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="text-destructive hover:text-destructive"
                                            onClick={() => setIsDeleting(true)}
                                        >
                                            Delete
                                        </Button>
                                    </section>
                                )}
                            </div>
                        )}
                    </div>

                    {tab === 'settings' && can.update && (
                        <div className="flex shrink-0 items-center justify-end gap-2 border-t px-5 py-3">
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={close}
                            >
                                Close
                            </Button>
                            <SubmitButton
                                icon={Check}
                                processing={isSaving}
                                form={FORM_ID}
                                data-test="save-location-button"
                            >
                                Save changes
                            </SubmitButton>
                        </div>
                    )}
                </SheetContent>
            </Sheet>

            {can.delete && (
                <ConfirmDelete
                    action={DeleteLocationController.form(location.id)}
                    title={`Delete ${location.name}?`}
                    description="This can't be undone."
                    trigger={null}
                    open={isDeleting}
                    onOpenChange={setIsDeleting}
                />
            )}
        </>
    );
}
