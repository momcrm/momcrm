import { Link, router } from '@inertiajs/react';
import {
    Check,
    FileSignature,
    FileText,
    LayoutDashboard,
    Settings,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent, ReactNode } from 'react';
import Attachments from '@/components/attachments';
import ConfirmDelete from '@/components/confirm-delete';
import {
    ContractFields,
    useContractForm,
} from '@/components/contracts/contract-fields';
import {
    contractEndsSoon,
    contractStatusTones,
} from '@/components/contracts/contract-status';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import {
    CustomFieldValueView,
    hasCustomFieldValue,
} from '@/components/custom-fields/custom-fields-form';
import LinkedRecords from '@/components/custom-fields/linked-records';
import { formatDay } from '@/components/services/service-detail';
import SoftBadge from '@/components/soft-badge';
import StatusPill from '@/components/status-pill';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { daysBetween, today } from '@/lib/dates';
import { cn } from '@/lib/utils';
import DeleteContractController from '@/actions/App/Contract/Controllers/DeleteContractController';
import { update } from '@/routes/contracts';
import { store as storeDocuments } from '@/routes/contracts/attachments';
import { show as showCustomer } from '@/routes/customers';
import type {
    Abilities,
    AttachmentItem,
    ContractItem,
    CustomerOption,
    LinkedRecordGroup,
    Option,
} from '@/types';

/**
 * A contract as its company's Contracts tab lists it: with its documents and
 * what links to it.
 */
export type ContractRow = ContractItem & {
    documents: AttachmentItem[];
    /** What points at the contract through record-link custom fields. */
    linked_records: LinkedRecordGroup[];
};

type Detail = { label: string; value: ReactNode };

export type ContractSheetTab = 'overview' | 'documents' | 'settings';

const FORM_ID = 'edit-contract-form';

const TABS: Array<{
    value: ContractSheetTab;
    label: string;
    icon: LucideIcon;
}> = [
    { value: 'overview', label: 'Overview', icon: LayoutDashboard },
    { value: 'documents', label: 'Documents', icon: FileText },
    { value: 'settings', label: 'Settings', icon: Settings },
];

function plural(count: number, word: string): string {
    return `${count} ${word}${count === 1 ? '' : 's'}`;
}

/**
 * Where the contract's term stands today: not started, running out, or over.
 */
function termSummary(contract: ContractItem): string | null {
    const now = today();

    if (contract.starts_on && contract.starts_on > now) {
        return `Starts in ${plural(daysBetween(now, contract.starts_on), 'day')}`;
    }

    if (!contract.ends_on) {
        return contract.starts_on ? 'No end date' : null;
    }

    const days = daysBetween(now, contract.ends_on);

    if (days < 0) {
        return `Ended ${plural(-days, 'day')} ago`;
    }

    return days === 0 ? 'Ends today' : `Ends in ${plural(days, 'day')}`;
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
 * The contract at a glance: its status, its term, its details and custom
 * fields, its notes, and the records that link to it.
 */
function ContractOverview({
    customer,
    contract,
    typeLabel,
    statusLabel,
    onShowDocuments,
}: {
    customer: CustomerOption;
    contract: ContractRow;
    typeLabel: string;
    statusLabel: string;
    onShowDocuments: () => void;
}) {
    const customFields = useCustomFields('contract');
    const summary = termSummary(contract);
    const documents = contract.documents.length;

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
        { label: 'Type', value: typeLabel },
        { label: 'Purchase order', value: contract.purchase_order },
        {
            label: 'Documents',
            value: (
                <button
                    type="button"
                    onClick={onShowDocuments}
                    className="hover:underline"
                >
                    {documents > 0 ? plural(documents, 'document') : 'None yet'}
                </button>
            ),
        },
        ...customFields
            .filter((field) =>
                hasCustomFieldValue(field, contract.custom_fields[field.id]),
            )
            .map((field) => ({
                label: field.name,
                value: (
                    <CustomFieldValueView
                        field={field}
                        value={contract.custom_fields[field.id]}
                    />
                ),
            })),
    ];

    return (
        <div className="space-y-5">
            <div className="flex flex-wrap items-center gap-1.5">
                <StatusPill tone={contractStatusTones[contract.status]}>
                    {statusLabel}
                </StatusPill>
                {contractEndsSoon(contract) && (
                    <SoftBadge tone="warning">Ends soon</SoftBadge>
                )}
            </div>

            {contract.description && (
                <p className="text-sm text-soft-foreground">
                    {contract.description}
                </p>
            )}

            <section className="space-y-2">
                <SectionHeading title="Term" />
                <div className="rounded-lg border bg-card p-3.5 text-sm">
                    <dl className="grid grid-cols-3 gap-x-6">
                        {[
                            { label: 'Signed', day: contract.signed_on },
                            { label: 'Starts', day: contract.starts_on },
                            { label: 'Ends', day: contract.ends_on },
                        ].map(({ label, day }) => (
                            <div key={label} className="min-w-0">
                                <dt className="text-xs text-muted-foreground">
                                    {label}
                                </dt>
                                <dd className="mt-0.5 truncate tabular-nums">
                                    {formatDay(day)}
                                </dd>
                            </div>
                        ))}
                    </dl>
                    {summary && (
                        <p className="mt-3 border-t pt-2.5 text-xs text-muted-foreground">
                            {summary}
                        </p>
                    )}
                </div>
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

            {contract.notes && (
                <section className="space-y-2">
                    <SectionHeading title="Notes" />
                    <p className="rounded-lg border bg-card p-3.5 text-sm whitespace-pre-line">
                        {contract.notes}
                    </p>
                </section>
            )}

            <LinkedRecords groups={contract.linked_records} />
        </div>
    );
}

/**
 * A contract in a sheet beside its company's Contracts tab, in tabs: an
 * overview of it, its signed copy and other documents, and its settings,
 * where it is edited or deleted.
 */
export default function ContractSheet({
    customer,
    contract,
    open,
    initialTab = 'overview',
    types,
    statuses,
    contractCan,
    documentCan,
    reload,
    onClose,
}: {
    customer: CustomerOption;
    contract: ContractRow;
    /** The tab it opens on, such as Settings from the row's menu. */
    initialTab?: ContractSheetTab;
    /** False while the sheet slides away, still showing the contract. */
    open: boolean;
    types: Option[];
    statuses: Option[];
    contractCan: Abilities;
    documentCan: Abilities;
    /** The page props to reload after a change. */
    reload: string[];
    onClose: () => void;
}) {
    const canManage = Boolean(contractCan.update || contractCan.delete);
    const tabs = TABS.filter((tab) => tab.value !== 'settings' || canManage);
    const counts: Partial<Record<ContractSheetTab, number>> = {
        documents: contract.documents.length,
    };
    const [tab, setTab] = useState<ContractSheetTab>(
        tabs.some((option) => option.value === initialTab)
            ? initialTab
            : 'overview',
    );
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);
    const form = useContractForm(contract);
    const label = (options: Option[], value: string) =>
        options.find((option) => option.value === value)?.label ?? value;

    const onSubmit = (event: FormEvent) => {
        event.preventDefault();
        router.put(update.url(contract.id), form.payload(), {
            only: reload,
            preserveScroll: true,
            preserveState: true,
            onStart: () => setIsSaving(true),
            onFinish: () => setIsSaving(false),
            onError: setErrors,
            onSuccess: () => setErrors({}),
        });
    };

    return (
        <>
            <Sheet open={open} onOpenChange={(isOpen) => !isOpen && onClose()}>
                <SheetContent
                    className="w-full gap-0 bg-card p-0 sm:max-w-[34rem]"
                    resizable
                    widthStorageKey="contract-sheet-width"
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();
                        (event.currentTarget as HTMLElement | null)?.focus();
                    }}
                >
                    <div className="shrink-0 space-y-0.5 px-5 pt-4 pr-12">
                        <SheetTitle className="flex min-w-0 items-center gap-2 text-title leading-[1.45]">
                            <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-muted text-soft-foreground">
                                <FileSignature className="size-3.5" />
                            </span>
                            <span className="truncate">{contract.title}</span>
                        </SheetTitle>
                        <SheetDescription className="truncate pl-8 text-ui text-soft-foreground">
                            {`${label(types, contract.type)} · ${customer.name}`}
                        </SheetDescription>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Contract"
                        className="mt-4 flex shrink-0 gap-4 overflow-x-auto px-5 text-sm shadow-[inset_0_-1px_0_var(--border)]"
                    >
                        {tabs.map(({ value, label: tabLabel, icon: Icon }) => (
                            <button
                                key={value}
                                type="button"
                                role="tab"
                                id={`contract-tab-${value}`}
                                aria-selected={tab === value}
                                aria-controls="contract-tab-panel"
                                onClick={() => setTab(value)}
                                className={cn(
                                    'flex shrink-0 items-center gap-1.5 border-b-2 pb-2 transition-colors outline-none focus-visible:text-foreground',
                                    tab === value
                                        ? 'border-foreground font-medium text-foreground'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <Icon className="size-3.5" />
                                {tabLabel}
                                {(counts[value] ?? 0) > 0 && (
                                    <span className="text-xs font-normal text-subtle-foreground tabular-nums">
                                        {counts[value]}
                                    </span>
                                )}
                            </button>
                        ))}
                    </div>

                    <div
                        id="contract-tab-panel"
                        role="tabpanel"
                        aria-labelledby={`contract-tab-${tab}`}
                        className="min-h-0 flex-1 overflow-y-auto px-5 py-4"
                    >
                        {tab === 'overview' && (
                            <ContractOverview
                                customer={customer}
                                contract={contract}
                                typeLabel={label(types, contract.type)}
                                statusLabel={label(statuses, contract.status)}
                                onShowDocuments={() => setTab('documents')}
                            />
                        )}
                        {tab === 'documents' && (
                            <section className="space-y-2">
                                <SectionHeading title="Signed copies and other documents" />
                                <Attachments
                                    attachments={contract.documents}
                                    uploadUrl={storeDocuments.url(contract.id)}
                                    reload={reload}
                                    can={documentCan}
                                />
                            </section>
                        )}
                        {tab === 'settings' && (
                            <div className="space-y-8">
                                {contractCan.update && (
                                    <form id={FORM_ID} onSubmit={onSubmit}>
                                        <ContractFields
                                            form={form}
                                            types={types}
                                            statuses={statuses}
                                            errors={errors}
                                        />
                                    </form>
                                )}
                                {contractCan.delete && (
                                    <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-destructive/30 px-3.5 py-3">
                                        <div className="min-w-0">
                                            <h3 className="text-sm font-medium">
                                                Delete contract
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                Takes it and its documents off
                                                this company for good.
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

                    {tab === 'settings' && contractCan.update && (
                        <div className="flex shrink-0 items-center justify-end gap-2 border-t px-5 py-3">
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={onClose}
                            >
                                Close
                            </Button>
                            <SubmitButton
                                icon={Check}
                                processing={isSaving}
                                form={FORM_ID}
                            >
                                Save changes
                            </SubmitButton>
                        </div>
                    )}
                </SheetContent>
            </Sheet>

            {contractCan.delete && (
                <ConfirmDelete
                    action={DeleteContractController.form(contract.id)}
                    title={`Delete ${contract.title}?`}
                    description="Its documents are deleted with it. This can't be undone."
                    trigger={null}
                    open={isDeleting}
                    onOpenChange={setIsDeleting}
                    onSuccess={() => setIsDeleting(false)}
                />
            )}
        </>
    );
}
