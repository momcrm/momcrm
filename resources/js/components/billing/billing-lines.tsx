import type { ReactNode } from 'react';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { formatCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import type { BillingLine } from '@/types';

/**
 * Lines to bill, each with a tick, as Amphora's Verify step lists them, under
 * a tick for them all and over their total.
 */
export default function BillingLines({
    lines,
    currency,
    ticked,
    onToggle,
    onToggleAll,
}: {
    lines: BillingLine[];
    currency: string;
    ticked: Set<string>;
    onToggle: (key: string, isOn: boolean) => void;
    onToggleAll: (isOn: boolean) => void;
}) {
    const total = lines
        .filter((line) => ticked.has(line.key))
        .reduce((sum, line) => sum + line.total_in_cents, 0);

    return (
        <TickList
            id="lines"
            label="Invoice items"
            count={lines.length}
            tickedCount={ticked.size}
            onToggleAll={onToggleAll}
            footer={
                <>
                    <span>Total before tax</span>
                    <span className="text-sm font-semibold text-foreground tabular-nums">
                        {formatCents(total, currency)}
                    </span>
                </>
            }
        >
            {lines.map((line) => (
                <TickRow
                    key={line.key}
                    id={`line-${line.key}`}
                    isTicked={ticked.has(line.key)}
                    onToggle={(isOn) => onToggle(line.key, isOn)}
                    title={line.description}
                    detail={
                        <>
                            <KindBadge
                                kind={
                                    line.kind === 'charge'
                                        ? 'Waiting line'
                                        : 'Service'
                                }
                            />
                            {line.quantity > 1 &&
                                `${line.quantity} × ${formatCents(line.unit_price_in_cents, currency)}`}
                        </>
                    }
                    amount={formatCents(line.total_in_cents, currency)}
                />
            ))}
        </TickList>
    );
}

/**
 * A bordered list of rows to tick, with a header that ticks them all and
 * says how many are ticked, and an optional footer.
 */
export function TickList({
    id,
    label,
    count,
    tickedCount,
    onToggleAll,
    footer,
    children,
}: {
    id: string;
    label: string;
    count: number;
    tickedCount: number;
    onToggleAll: (isOn: boolean) => void;
    footer?: ReactNode;
    children: ReactNode;
}) {
    return (
        <div className="overflow-hidden rounded-lg border">
            <div className="flex items-center gap-3 border-b bg-muted/40 px-3 py-2 text-xs text-muted-foreground">
                <Checkbox
                    id={`${id}-all`}
                    aria-label={`Tick all ${label.toLowerCase()}`}
                    checked={
                        tickedCount === 0
                            ? false
                            : tickedCount === count
                              ? true
                              : 'indeterminate'
                    }
                    onCheckedChange={(isOn) => onToggleAll(isOn === true)}
                />
                <Label
                    htmlFor={`${id}-all`}
                    className="flex-1 text-xs font-medium text-muted-foreground"
                >
                    {label}
                </Label>
                <span className="tabular-nums">
                    {tickedCount} of {count} ticked
                </span>
            </div>
            <ul className="divide-y">{children}</ul>
            {footer && (
                <div className="flex items-center justify-between gap-3 border-t bg-muted/30 px-3 py-2.5 text-[13px] text-muted-foreground">
                    {footer}
                </div>
            )}
        </div>
    );
}

/**
 * One row of a {@link TickList}: a tick, what it is, and what it costs, with
 * room after for actions on it.
 */
export function TickRow({
    id,
    isTicked,
    onToggle,
    title,
    detail,
    amount,
    actions,
}: {
    id: string;
    isTicked: boolean;
    onToggle: (isOn: boolean) => void;
    title: ReactNode;
    detail?: ReactNode;
    amount?: ReactNode;
    actions?: ReactNode;
}) {
    return (
        <li
            className={cn(
                'flex items-center gap-3 px-3 py-2.5 text-sm transition-colors',
                isTicked ? 'bg-card' : 'bg-muted/20',
            )}
        >
            <Checkbox
                id={id}
                checked={isTicked}
                onCheckedChange={(isOn) => onToggle(isOn === true)}
            />
            <Label
                htmlFor={id}
                className={cn(
                    'flex min-w-0 flex-1 cursor-pointer flex-col items-start gap-1 leading-snug font-normal',
                    !isTicked && 'opacity-60',
                )}
            >
                <span className="block w-full truncate font-medium">
                    {title}
                </span>
                {detail && (
                    <span className="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs text-muted-foreground">
                        {detail}
                    </span>
                )}
            </Label>
            {amount && (
                <span
                    className={cn(
                        'font-medium tabular-nums',
                        !isTicked && 'text-muted-foreground line-through',
                    )}
                >
                    {amount}
                </span>
            )}
            {actions}
        </li>
    );
}

/** A small label for where a line comes from. */
export function KindBadge({ kind }: { kind: string }) {
    return (
        <span className="rounded-sm bg-muted px-1.5 py-px text-[11px] font-medium text-soft-foreground">
            {kind}
        </span>
    );
}

/** Today's month as YYYY-MM in the browser's time zone. */
export function thisMonth(): string {
    const now = new Date();

    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
}
