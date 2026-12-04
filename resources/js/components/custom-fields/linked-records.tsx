import { Link, router, useHttp } from '@inertiajs/react';
import { Plus, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import { ObjectGlyph } from '@/components/custom-objects/object-icon';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { holders, link } from '@/routes/custom-fields';
import type { LinkedRecordGroup, Option } from '@/types';

/**
 * What points at a record through record-link custom fields, grouped by the
 * link: "Repairs · Tickets · Vehicle" lists the tickets whose Vehicle is this
 * record, under what this end of the link is called. A record can be linked
 * and unlinked from here, which changes the record at the other end. Renders
 * nothing when no link points at this kind of record.
 */
export default function LinkedRecords({
    groups,
}: {
    groups: LinkedRecordGroup[];
}) {
    /** Groups as last changed here, until the page sends them afresh. */
    const [changes, setChanges] = useState<{
        from: LinkedRecordGroup[];
        byKey: Record<string, LinkedRecordGroup>;
    }>({ from: groups, byKey: {} });
    const changed = changes.from === groups ? changes.byKey : {};
    const http = useHttp<
        { record: string; linked: string; attach: boolean },
        { group: LinkedRecordGroup | null }
    >({ record: '', linked: '', attach: true });

    if (groups.length === 0) {
        return null;
    }

    const change = async (
        group: LinkedRecordGroup,
        recordId: string,
        attach: boolean,
    ) => {
        http.transform(() => ({
            record: recordId,
            linked: group.record_id,
            attach,
        }));

        try {
            const response = await http.put(link.url(group.key));

            if (response.group) {
                setChanges({
                    from: groups,
                    byKey: { ...changed, [group.key]: response.group },
                });
            }

            router.reload();
        } catch {
            toast.error(
                attach
                    ? "That record couldn't be linked. You may not be allowed to change it."
                    : "That record couldn't be unlinked. You may not be allowed to change it.",
            );
        }
    };

    return (
        <section className="rounded-lg border bg-card shadow-xs">
            <h2 className="border-b px-4 py-2.5 text-sm font-medium">
                Linked records
            </h2>
            <div className="divide-y">
                {groups
                    .map((group) => changed[group.key] ?? group)
                    .map((group) => (
                        <div key={group.key} className="px-4 py-3">
                            <h3 className="flex items-center gap-1.5 text-xs text-muted-foreground">
                                {group.icon && (
                                    <ObjectGlyph
                                        icon={group.icon}
                                        hue={null}
                                        className="size-3.5"
                                    />
                                )}
                                <span className="font-medium text-foreground">
                                    {group.name}
                                </span>
                                <span className="truncate">
                                    ·{' '}
                                    {group.name === group.source
                                        ? group.field
                                        : `${group.source} · ${group.field}`}
                                </span>
                                <span className="ml-auto tabular-nums">
                                    {group.count}
                                </span>
                                <AddLinkedRecord
                                    group={group}
                                    onPick={(recordId) =>
                                        void change(group, recordId, true)
                                    }
                                />
                            </h3>
                            {group.records.length === 0 ? (
                                <p className="mt-1.5 px-2 text-sm text-muted-foreground">
                                    None
                                </p>
                            ) : (
                                <ul className="mt-1.5 space-y-0.5 text-sm">
                                    {group.records.map((record) => (
                                        <li
                                            key={record.id}
                                            className="group/record flex items-center rounded-md hover:bg-accent/60"
                                        >
                                            <Link
                                                href={record.url}
                                                className="block min-w-0 flex-1 truncate px-2 py-1"
                                            >
                                                {record.title}
                                            </Link>
                                            <button
                                                type="button"
                                                aria-label={`Unlink ${record.title}`}
                                                title="Unlink"
                                                disabled={http.processing}
                                                onClick={() =>
                                                    void change(
                                                        group,
                                                        record.id,
                                                        false,
                                                    )
                                                }
                                                className="mr-1 flex size-5 shrink-0 items-center justify-center rounded text-muted-foreground opacity-0 outline-none group-hover/record:opacity-100 hover:bg-accent hover:text-foreground focus-visible:opacity-100 focus-visible:ring-2 focus-visible:ring-ring/50"
                                            >
                                                <X className="size-3.5" />
                                            </button>
                                        </li>
                                    ))}
                                </ul>
                            )}
                            {group.count > group.records.length && (
                                <p className="mt-1 px-2 text-xs text-muted-foreground">
                                    and {group.count - group.records.length}{' '}
                                    more
                                </p>
                            )}
                        </div>
                    ))}
            </div>
        </section>
    );
}

/**
 * Picks a record to link from this end: one of the records the link's field
 * is on, looked up as the person types.
 */
function AddLinkedRecord({
    group,
    onPick,
}: {
    group: LinkedRecordGroup;
    onPick: (recordId: string) => void;
}) {
    const [isOpen, setIsOpen] = useState(false);
    const [query, setQuery] = useState('');
    const [records, setRecords] = useState<Option[] | null>(null);
    const filterInput = useRef<HTMLInputElement>(null);
    const http = useHttp<Record<string, never>, { records: Option[] }>();
    const linked = group.records.map((record) => record.id);
    const offered = records?.filter((record) => !linked.includes(record.value));

    useEffect(() => {
        if (!isOpen) {
            return;
        }

        const timer = window.setTimeout(
            () => {
                http.cancel();
                void http
                    .get(
                        holders.url(group.key, {
                            query: { search: query.trim() },
                        }),
                    )
                    .then((response) => setRecords(response.records))
                    .catch(() => undefined);
            },
            query ? 200 : 0,
        );

        return () => window.clearTimeout(timer);
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [isOpen, query, group.key]);

    return (
        <DropdownMenu
            open={isOpen}
            onOpenChange={(open) => {
                setIsOpen(open);

                if (open) {
                    requestAnimationFrame(() => filterInput.current?.focus());
                } else {
                    setQuery('');
                }
            }}
        >
            <DropdownMenuTrigger
                aria-label={`Link to ${group.name}`}
                title="Link a record"
                className="flex size-5 shrink-0 items-center justify-center rounded text-muted-foreground outline-none hover:bg-accent hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
            >
                <Plus className="size-3.5" />
            </DropdownMenuTrigger>
            <DropdownMenuContent
                align="end"
                className="max-h-72 w-60 overflow-y-auto"
            >
                <input
                    ref={filterInput}
                    value={query}
                    onChange={(event) => setQuery(event.target.value)}
                    onKeyDown={(event) => {
                        if (event.key === 'Escape') {
                            return;
                        }

                        event.stopPropagation();

                        if (event.key === 'ArrowDown') {
                            event.preventDefault();
                            event.currentTarget
                                .closest('[role="menu"]')
                                ?.querySelector<HTMLElement>(
                                    '[role="menuitem"]',
                                )
                                ?.focus();
                        }

                        if (event.key === 'Enter' && offered?.[0]) {
                            event.preventDefault();
                            setIsOpen(false);
                            onPick(offered[0].value);
                        }
                    }}
                    placeholder={`Search ${group.source.toLowerCase()}…`}
                    aria-label={`Search ${group.source}`}
                    className="h-8 w-full bg-transparent px-2 text-sm outline-none placeholder:text-subtle-foreground"
                />
                <DropdownMenuSeparator />
                {offered === undefined && (
                    <p className="px-2 py-1.5 text-sm text-muted-foreground">
                        Loading…
                    </p>
                )}
                {offered?.length === 0 && (
                    <p className="px-2 py-1.5 text-sm text-muted-foreground">
                        No matches.
                    </p>
                )}
                {offered?.map((record) => (
                    <DropdownMenuItem
                        key={record.value}
                        onSelect={() => onPick(record.value)}
                    >
                        <span className="truncate">{record.label}</span>
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
