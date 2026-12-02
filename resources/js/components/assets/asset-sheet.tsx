import { Form, Link, router } from '@inertiajs/react';
import {
    BookOpen,
    Copy,
    HardDrive,
    History,
    KeyRound,
    LayoutDashboard,
    Settings,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import { AssetFields } from '@/components/assets/asset-fields';
import AssetLogsTimeline from '@/components/assets/asset-logs';
import type { AssetLogs } from '@/components/assets/asset-logs';
import LinkedArticles from '@/components/articles/linked-articles';
import ConfirmDelete from '@/components/confirm-delete';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import {
    CustomFieldValueView,
    hasCustomFieldValue,
} from '@/components/custom-fields/custom-fields-form';
import LinkedRecords from '@/components/custom-fields/linked-records';
import { LabelChips } from '@/components/labels';
import { formatDay } from '@/components/services/service-detail';
import StatusPill from '@/components/status-pill';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';
import DeleteAssetController from '@/actions/App/Asset/Controllers/DeleteAssetController';
import UpdateAssetController from '@/actions/App/Asset/Controllers/UpdateAssetController';
import {
    assets as assetsTab,
    secrets as customerSecrets,
    show as showCustomer,
} from '@/routes/customers';
import type {
    Abilities,
    Asset,
    AttachedArticle,
    CustomerOption,
    LinkedRecordGroup,
    Option,
    SecretItem,
} from '@/types';

/**
 * The asset open in its sheet, with what is attached to it.
 */
export type OpenedAsset = {
    asset: Asset;
    can: Abilities;
    /** Knowledge base articles attached to the asset. */
    articles: AttachedArticle[];
    /** What points at this asset through record-link custom fields. */
    linkedRecords: LinkedRecordGroup[];
    secrets: SecretItem[];
    dates: { created_at: string | null; updated_at: string | null };
};

type Detail = { label: string; value: ReactNode };

const FORM_ID = 'edit-asset-form';

type Tab = 'overview' | 'secrets' | 'articles' | 'logs' | 'settings';

const TABS: Array<{ value: Tab; label: string; icon: LucideIcon }> = [
    { value: 'overview', label: 'Overview', icon: LayoutDashboard },
    { value: 'secrets', label: 'Secrets', icon: KeyRound },
    { value: 'articles', label: 'Articles', icon: BookOpen },
    { value: 'logs', label: 'Logs', icon: History },
    { value: 'settings', label: 'Settings', icon: Settings },
];

async function copySerialNumber(serialNumber: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(serialNumber);
        toast.success('Serial number copied.');
    } catch {
        toast.error("Couldn't copy the serial number.");
    }
}

/**
 * A small uppercase heading over one part of a tab.
 */
function SectionHeading({
    title,
    action,
}: {
    title: string;
    action?: ReactNode;
}) {
    return (
        <div className="flex min-h-7 items-center justify-between gap-2">
            <h3 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                {title}
            </h3>
            {action}
        </div>
    );
}

/**
 * What the asset is at a glance: its labels, its description, the facts
 * about it (whose it is, its status, its serial number and where it is), and
 * the records that link to it.
 */
function AssetOverview({
    customer,
    opened,
    statuses,
    locations,
}: {
    customer: CustomerOption;
    opened: OpenedAsset;
    statuses: Option[];
    locations: CustomerOption[];
}) {
    const { asset, linkedRecords, dates } = opened;
    const customFields = useCustomFields('asset');
    const location = locations.find(
        (option) => option.id === asset.location_id,
    );

    const details: Detail[] = [
        {
            label: 'Customer',
            value: (
                <Link
                    href={showCustomer(customer.id)}
                    className="truncate hover:underline"
                >
                    {customer.name}
                </Link>
            ),
        },
        {
            label: 'Status',
            value: (
                <StatusPill
                    tone={asset.status === 'retired' ? 'neutral' : 'success'}
                >
                    {statuses.find((option) => option.value === asset.status)
                        ?.label ?? asset.status}
                </StatusPill>
            ),
        },
        {
            label: 'Serial number',
            value: asset.serial_number && (
                <span className="flex min-w-0 items-center gap-1">
                    <span className="truncate font-mono">
                        {asset.serial_number}
                    </span>
                    <Button
                        type="button"
                        variant="ghost"
                        size="icon-xs"
                        aria-label="Copy the serial number"
                        onClick={() =>
                            void copySerialNumber(asset.serial_number ?? '')
                        }
                    >
                        <Copy className="size-3" />
                    </Button>
                </span>
            ),
        },
        { label: 'Location', value: location?.name },
        ...customFields
            .filter((field) =>
                hasCustomFieldValue(field, asset.custom_fields[field.id]),
            )
            .map((field) => ({
                label: field.name,
                value: (
                    <CustomFieldValueView
                        field={field}
                        value={asset.custom_fields[field.id]}
                    />
                ),
            })),
        { label: 'Added', value: formatDay(dates.created_at) },
        { label: 'Changed', value: formatDay(dates.updated_at) },
    ];

    return (
        <div className="space-y-5">
            <LabelChips labels={asset.labels ?? []} />

            {asset.description ? (
                <p className="text-sm whitespace-pre-line">
                    {asset.description}
                </p>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No description yet.
                </p>
            )}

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
 * The logins and keys saved for the asset. They are revealed and changed on
 * the customer's Secrets tab, which the link opens filtered to this asset.
 */
function AssetSecrets({
    customerId,
    assetId,
    secrets,
}: {
    customerId: string;
    assetId: string;
    secrets: SecretItem[];
}) {
    return (
        <section className="space-y-2">
            <SectionHeading
                title="Secrets"
                action={
                    <Button variant="ghost" size="sm" className="h-7" asChild>
                        <Link
                            href={customerSecrets(customerId, {
                                query: { asset: assetId },
                            })}
                        >
                            {secrets.length > 0
                                ? 'Open secrets'
                                : 'Add a secret'}
                        </Link>
                    </Button>
                }
            />
            {secrets.length > 0 ? (
                <ul className="divide-y rounded-lg border bg-card">
                    {secrets.map((secret) => (
                        <li
                            key={secret.id}
                            className="flex h-10 items-center gap-2.5 px-3 text-sm"
                        >
                            <KeyRound className="size-4 text-subtle-foreground" />
                            <span className="truncate">{secret.title}</span>
                        </li>
                    ))}
                </ul>
            ) : (
                <p className="text-sm text-muted-foreground">
                    No logins or keys saved for this asset.
                </p>
            )}
        </section>
    );
}

/**
 * An asset in a sheet beside its customer's Assets tab, in tabs: an overview
 * of it, its secrets, its articles, its change history (loaded when opened),
 * and its settings, where it is edited or deleted. Closing goes back to the
 * tab.
 */
export default function AssetSheet({
    customer,
    opened,
    logs,
    statuses,
    locations,
}: {
    customer: CustomerOption;
    opened: OpenedAsset;
    /** The asset's change history, once the Logs tab has asked for it. */
    logs: AssetLogs | undefined;
    statuses: Option[];
    locations: CustomerOption[];
}) {
    const { asset, can } = opened;
    const canManage = Boolean(can.update || can.delete);
    const tabs = TABS.filter((tab) => tab.value !== 'settings' || canManage);
    const counts: Partial<Record<Tab, number>> = {
        secrets: opened.secrets.length,
        articles: opened.articles.length,
    };
    const [isOpen, setIsOpen] = useState(true);
    const [tab, setTab] = useState<Tab>('overview');
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const close = () => {
        setIsOpen(false);
        router.get(assetsTab(customer.id).url, {}, { preserveScroll: true });
    };

    const showTab = (next: Tab) => {
        setTab(next);

        if (next === 'logs') {
            router.reload({ only: ['assetLogs'] });
        }
    };

    return (
        <>
            <Sheet open={isOpen} onOpenChange={(open) => !open && close()}>
                <SheetContent
                    className="w-full gap-0 bg-card p-0 sm:max-w-[34rem]"
                    resizable
                    widthStorageKey="asset-sheet-width"
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();
                        (event.currentTarget as HTMLElement | null)?.focus();
                    }}
                >
                    <div className="shrink-0 space-y-0.5 px-5 pt-4 pr-12">
                        <SheetTitle className="flex min-w-0 items-center gap-2 text-title leading-[1.45]">
                            <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-muted text-soft-foreground">
                                <HardDrive className="size-3.5" />
                            </span>
                            <span className="truncate">{asset.name}</span>
                        </SheetTitle>
                        <SheetDescription className="pl-8 text-ui text-soft-foreground">
                            Asset
                        </SheetDescription>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Asset"
                        className="mt-4 flex shrink-0 gap-4 overflow-x-auto px-5 text-sm shadow-[inset_0_-1px_0_var(--border)]"
                    >
                        {tabs.map(({ value, label, icon: Icon }) => (
                            <button
                                key={value}
                                type="button"
                                role="tab"
                                id={`asset-tab-${value}`}
                                aria-selected={tab === value}
                                aria-controls="asset-tab-panel"
                                onClick={() => showTab(value)}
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
                        id="asset-tab-panel"
                        role="tabpanel"
                        aria-labelledby={`asset-tab-${tab}`}
                        className="min-h-0 flex-1 overflow-y-auto px-5 py-4"
                    >
                        {tab === 'overview' && (
                            <AssetOverview
                                customer={customer}
                                opened={opened}
                                statuses={statuses}
                                locations={locations}
                            />
                        )}
                        {tab === 'secrets' && (
                            <AssetSecrets
                                customerId={customer.id}
                                assetId={asset.id}
                                secrets={opened.secrets}
                            />
                        )}
                        {tab === 'articles' && (
                            <LinkedArticles
                                target="asset"
                                recordId={asset.id}
                                articles={opened.articles}
                                canEdit={Boolean(can.update)}
                                reload={['opened']}
                            />
                        )}
                        {tab === 'logs' && (
                            <AssetLogsTimeline
                                logs={logs}
                                locations={locations}
                                statuses={statuses}
                            />
                        )}
                        {tab === 'settings' && (
                            <div className="space-y-8">
                                {can.update && (
                                    <Form
                                        {...UpdateAssetController.form(
                                            asset.id,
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
                                            <AssetFields
                                                asset={asset}
                                                statuses={statuses}
                                                locations={locations}
                                                errors={errors}
                                            />
                                        )}
                                    </Form>
                                )}
                                {can.delete && (
                                    <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-destructive/30 px-3.5 py-3">
                                        <div className="min-w-0">
                                            <h3 className="text-sm font-medium">
                                                Delete asset
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                Takes it off this customer for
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
                            <Button
                                type="submit"
                                form={FORM_ID}
                                disabled={isSaving}
                                data-test="save-asset-button"
                            >
                                {isSaving && <Spinner />}
                                Save changes
                            </Button>
                        </div>
                    )}
                </SheetContent>
            </Sheet>

            {can.delete && (
                <ConfirmDelete
                    action={DeleteAssetController.form(asset.id)}
                    title={`Delete ${asset.name}?`}
                    description="This can't be undone."
                    trigger={null}
                    open={isDeleting}
                    onOpenChange={setIsDeleting}
                />
            )}
        </>
    );
}
