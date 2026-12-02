import type { ReactNode } from 'react';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import { CustomFieldValueView } from '@/components/custom-fields/custom-fields-form';
import { Skeleton } from '@/components/ui/skeleton';
import { cn } from '@/lib/utils';
import type {
    AuditChange,
    AuditLogItem,
    CustomField,
    CustomFieldValue,
    CustomerOption,
    Option,
} from '@/types';

/**
 * The asset's latest recorded changes, and how many there are in all.
 */
export type AssetLogs = { items: AuditLogItem[]; total: number };

type Line = { key: string; label: string; old: ReactNode; new: ReactNode };

/** Columns every row has that say nothing about the asset itself. */
const HIDDEN_FIELDS = new Set([
    'id',
    'team_id',
    'customer_id',
    'created_at',
    'updated_at',
    'deleted_at',
]);

const FIELD_LABELS: Record<string, string> = {
    name: 'Name',
    serial_number: 'Serial number',
    location_id: 'Location',
    status: 'Status',
    description: 'Description',
};

const EVENT_TITLES: Record<AuditLogItem['event'], string> = {
    created: 'Added',
    updated: 'Changed',
    deleted: 'Deleted',
    viewed: 'Viewed',
};

const EVENT_DOTS: Record<AuditLogItem['event'], string> = {
    created: 'bg-success',
    updated: 'bg-primary',
    deleted: 'bg-destructive',
    viewed: 'bg-muted-foreground',
};

const timeFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
    timeStyle: 'short',
});

function parseCustomFields(
    value: string | null,
): Record<string, CustomFieldValue> {
    if (!value) {
        return {};
    }

    try {
        const parsed: unknown = JSON.parse(value);

        return parsed && typeof parsed === 'object' && !Array.isArray(parsed)
            ? (parsed as Record<string, CustomFieldValue>)
            : {};
    } catch {
        return {};
    }
}

/**
 * Turns one recorded change into the lines a person reads: field names in
 * words, locations and statuses by name, and each custom field on its own.
 */
function linesFor(
    change: AuditChange,
    describe: {
        locations: CustomerOption[];
        statuses: Option[];
        customFields: CustomField[];
    },
): Line[] {
    if (HIDDEN_FIELDS.has(change.field)) {
        return [];
    }

    if (change.field === 'custom_fields') {
        const before = parseCustomFields(change.old);
        const after = parseCustomFields(change.new);

        return [...new Set([...Object.keys(before), ...Object.keys(after)])]
            .filter(
                (id) =>
                    JSON.stringify(before[id]) !== JSON.stringify(after[id]),
            )
            .map((id) => {
                const field = describe.customFields.find(
                    (item) => item.id === id,
                );
                const show = (value: CustomFieldValue | undefined) =>
                    field ? (
                        <CustomFieldValueView field={field} value={value} />
                    ) : value == null || value === '' ? null : (
                        String(value)
                    );

                return {
                    key: `custom_fields.${id}`,
                    label: field?.name ?? 'A removed field',
                    old: show(before[id]),
                    new: show(after[id]),
                };
            });
    }

    const show = (value: string | null): ReactNode => {
        if (value === null || value === '') {
            return null;
        }

        if (change.field === 'location_id') {
            return (
                describe.locations.find((location) => location.id === value)
                    ?.name ?? 'A removed location'
            );
        }

        if (change.field === 'status') {
            return (
                describe.statuses.find((status) => status.value === value)
                    ?.label ?? value
            );
        }

        if (change.field === 'serial_number') {
            return <span className="font-mono">{value}</span>;
        }

        return value;
    };

    return [
        {
            key: change.field,
            label: FIELD_LABELS[change.field] ?? change.field,
            old: show(change.old),
            new: show(change.new),
        },
    ];
}

function Empty() {
    return <span className="text-muted-foreground">—</span>;
}

function LogsSkeleton() {
    return (
        <div className="space-y-5" aria-label="Loading the history">
            {[0, 1, 2].map((row) => (
                <div key={row} className="flex gap-3">
                    <Skeleton className="mt-1 size-2.5 rounded-full" />
                    <div className="flex-1 space-y-2">
                        <Skeleton className="h-4 w-40" />
                        <Skeleton className="h-3 w-64" />
                    </div>
                </div>
            ))}
        </div>
    );
}

/**
 * The asset's history as a timeline: when it was added and each change since,
 * who made it, and what each field went from and to.
 */
export default function AssetLogsTimeline({
    logs,
    locations,
    statuses,
}: {
    /** Undefined while the history loads. */
    logs: AssetLogs | undefined;
    locations: CustomerOption[];
    statuses: Option[];
}) {
    const customFields = useCustomFields('asset');

    if (logs === undefined) {
        return <LogsSkeleton />;
    }

    if (logs.items.length === 0) {
        return (
            <p className="text-sm text-muted-foreground">
                No changes recorded yet.
            </p>
        );
    }

    return (
        <div className="space-y-3">
            <ol className="relative">
                {logs.items.map((log, index) => {
                    const lines = log.changes
                        .flatMap((change) =>
                            linesFor(change, {
                                locations,
                                statuses,
                                customFields,
                            }),
                        )
                        .filter(
                            (line) =>
                                log.event === 'updated' ||
                                (line.new ?? line.old) !== null,
                        );
                    const isLast = index === logs.items.length - 1;

                    return (
                        <li
                            key={log.id}
                            className="relative flex gap-3 pb-5 last:pb-0"
                            data-test="asset-log"
                        >
                            {!isLast && (
                                <span
                                    aria-hidden
                                    className="absolute top-4 bottom-0 left-[4.5px] w-px bg-border"
                                />
                            )}
                            <span
                                aria-hidden
                                className={cn(
                                    'relative mt-1.5 size-2.5 shrink-0 rounded-full ring-4 ring-card',
                                    EVENT_DOTS[log.event],
                                )}
                            />
                            <div className="min-w-0 flex-1 space-y-1.5">
                                <p className="text-sm">
                                    <span className="font-medium">
                                        {EVENT_TITLES[log.event]}
                                    </span>
                                    <span className="text-muted-foreground">
                                        {' '}
                                        by {log.actor ?? 'the system'}
                                        {log.created_at &&
                                            ` · ${timeFormatter.format(new Date(log.created_at))}`}
                                    </span>
                                </p>
                                {lines.length > 0 && (
                                    <dl className="grid grid-cols-[minmax(0,8rem)_1fr] gap-x-3 gap-y-1 rounded-lg border bg-card px-3 py-2 text-sm">
                                        {lines.map((line) => (
                                            <div
                                                key={line.key}
                                                className="contents"
                                            >
                                                <dt className="truncate text-muted-foreground">
                                                    {line.label}
                                                </dt>
                                                <dd className="min-w-0 break-words">
                                                    {log.event === 'updated' ? (
                                                        <span className="inline-flex flex-wrap items-center gap-1.5">
                                                            <span className="text-muted-foreground line-through decoration-muted-foreground/50">
                                                                {line.old ?? (
                                                                    <Empty />
                                                                )}
                                                            </span>
                                                            <span
                                                                aria-hidden
                                                                className="text-subtle-foreground"
                                                            >
                                                                →
                                                            </span>
                                                            <span>
                                                                {line.new ?? (
                                                                    <Empty />
                                                                )}
                                                            </span>
                                                        </span>
                                                    ) : (
                                                        (line.new ??
                                                        line.old ?? <Empty />)
                                                    )}
                                                </dd>
                                            </div>
                                        ))}
                                    </dl>
                                )}
                            </div>
                        </li>
                    );
                })}
            </ol>
            {logs.total > logs.items.length && (
                <p className="text-xs text-muted-foreground">
                    Showing the latest {logs.items.length} of {logs.total}{' '}
                    changes.
                </p>
            )}
        </div>
    );
}
