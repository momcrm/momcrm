import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { nameHue } from '@/components/tickets/ticket-meta';
import { cn } from '@/lib/utils';
import { hueStyle } from '@/lib/colors';

/**
 * A record's name in its table's first column: a chip with its initial that
 * opens the record.
 */
export function RecordChip({
    name,
    href,
    isPerson = false,
    only,
}: {
    name: string;
    href: string;
    /** A person's initial sits in a circle, an organisation's in a square. */
    isPerson?: boolean;
    /**
     * When the chip opens something over the current page, the props to
     * reload; the page keeps its state and scroll.
     */
    only?: string[];
}) {
    return (
        <Link
            href={href}
            {...(only && {
                only,
                preserveState: true,
                preserveScroll: true,
            })}
            onClick={(event) => event.stopPropagation()}
            className="inline-flex h-5 min-w-0 items-center gap-1 rounded-[4px] bg-foreground/[0.04] pr-1.5 pl-1 text-foreground outline-none hover:bg-foreground/[0.08] focus-visible:ring-2 focus-visible:ring-ring"
        >
            <span
                aria-hidden
                className={cn(
                    'inline-flex size-3.5 shrink-0 items-center justify-center hue-soft text-[9px] leading-none font-semibold uppercase',
                    isPerson ? 'rounded-full' : 'rounded-[3px]',
                )}
                style={hueStyle(nameHue(name))}
            >
                {name.trim().charAt(0)}
            </span>
            <span className="truncate">{name}</span>
        </Link>
    );
}

/**
 * A link to somewhere outside the app (a website, an email address, a phone
 * number) as an outlined pill. It doesn't open the row it sits in.
 */
export function RecordLinkPill({
    href,
    children,
}: {
    href: string;
    children: ReactNode;
}) {
    const isWeb = /^https?:/i.test(href);

    return (
        <a
            href={href}
            target={isWeb ? '_blank' : undefined}
            rel={isWeb ? 'noreferrer' : undefined}
            onClick={(event) => event.stopPropagation()}
            className="inline-flex h-5 max-w-full min-w-0 items-center rounded-full border border-border-strong bg-foreground/[0.02] px-2 text-foreground outline-none hover:bg-foreground/[0.06] focus-visible:ring-2 focus-visible:ring-ring"
        >
            <span className="truncate">{children}</span>
        </a>
    );
}
