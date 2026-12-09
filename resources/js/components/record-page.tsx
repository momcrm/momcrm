import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import { nameHue } from '@/components/tickets/ticket-meta';
import { useInitials } from '@/hooks/use-initials';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';

/*
 * The pieces a lead's or deal's page is built from: a header card with the
 * record's name, its status path and figures, white cards for its sections,
 * and a side panel of details changed in place.
 */

/** A white panel that holds one of the page's sections. */
export function RecordCard({ children }: { children: ReactNode }) {
    return <div className="rounded-xl bg-card p-4 shadow-card">{children}</div>;
}

/**
 * The record's mark beside its name, in a colour picked from the name: a
 * person's initials, or an icon for a record that isn't a person.
 */
export function RecordAvatar({
    name,
    icon: Icon,
}: {
    name: string;
    icon?: LucideIcon;
}) {
    const getInitials = useInitials();

    return (
        <span
            aria-hidden
            className="inline-flex size-14 shrink-0 items-center justify-center rounded-2xl hue-soft text-lg font-semibold tracking-[-0.01em]"
            style={hueStyle(nameHue(name))}
        >
            {Icon ? <Icon className="size-6" /> : getInitials(name)}
        </span>
    );
}

/** The look of a small rounded link under the record's name. */
export const recordChipClass =
    'inline-flex h-7 max-w-full min-w-0 items-center gap-1.5 rounded-full border bg-background px-2.5 text-xs text-soft-foreground transition-colors duration-150 ease-snappy hover:border-border-strong hover:text-foreground [&>svg]:size-3.5 [&>svg]:shrink-0 [&>svg]:text-subtle-foreground';

/** The figures along the bottom of the header card, split by hairlines. */
export function RecordFacts({ children }: { children: ReactNode }) {
    return (
        <dl className="grid grid-cols-2 gap-px border-t bg-border sm:grid-cols-4">
            {children}
        </dl>
    );
}

/** One of the figures under the record's name. */
export function RecordFact({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    return (
        <div className="min-w-0 bg-card px-3 py-2.5">
            <dt className="px-2 text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-0.5 min-w-0 text-sm font-medium">{children}</dd>
        </div>
    );
}

/** A tinted line saying what became of the record: won, converted or lost. */
export function RecordNotice({
    icon: Icon,
    tone,
    children,
}: {
    icon: LucideIcon;
    tone: 'success' | 'destructive';
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm text-soft-foreground',
                tone === 'success'
                    ? 'border-success/25 bg-success/6'
                    : 'border-destructive/25 bg-destructive/6',
            )}
        >
            <Icon
                className={cn(
                    'mt-0.5 size-4 shrink-0',
                    tone === 'success' ? 'text-success' : 'text-destructive',
                )}
            />
            <div className="flex min-w-0 flex-1 items-center gap-3">
                {children}
            </div>
        </section>
    );
}

/** A titled group of label and value rows in the side panel. */
export function PanelSection({
    title,
    icon: Icon,
    children,
}: {
    title: string;
    icon: LucideIcon;
    children: ReactNode;
}) {
    return (
        <section className="space-y-1.5">
            <h2 className="flex items-center gap-1.5 px-2 text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                <Icon className="size-3.5" />
                {title}
            </h2>
            <dl className="grid grid-cols-[7rem_minmax(0,1fr)] items-center gap-x-2 text-sm">
                {children}
            </dl>
        </section>
    );
}

export function PanelRow({
    label,
    children,
}: {
    label: string;
    children: ReactNode;
}) {
    return (
        <>
            <dt className="truncate px-2 text-muted-foreground">{label}</dt>
            <dd className="min-w-0">{children}</dd>
        </>
    );
}

/** A value that can't be changed, lined up with the ones that can. */
export function Plain({ children }: { children: ReactNode }) {
    return (
        <span className="flex h-8 min-w-0 items-center gap-2 truncate px-2">
            {children}
        </span>
    );
}
