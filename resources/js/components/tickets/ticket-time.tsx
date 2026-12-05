import { router } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { toast } from 'sonner';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import { formatCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import { store } from '@/routes/tickets/time';
import { destroy } from '@/routes/time-entries';
import type { TicketTime, TimeEntryItem } from '@/types';

const RELOAD = ['drawer'];

/** Times a technician logs most, one click each. */
const QUICK_TIMES = [15, 30, 60, 120];

/** Today as YYYY-MM-DD in the browser's time zone. */
function today(): string {
    const now = new Date();
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

/**
 * Reads a time as people type it: "1h 15m", "1h", "45m", "1:15" or "1.25"
 * (a plain number is hours). Null when it can't be read.
 */
export function parseDuration(text: string): number | null {
    const value = text.trim().toLowerCase().replace(',', '.');

    if (value === '') {
        return null;
    }

    const clock = /^(\d+):([0-5]\d)$/.exec(value);

    if (clock) {
        return Number(clock[1]) * 60 + Number(clock[2]);
    }

    if (/^\d*\.?\d+$/.test(value)) {
        return Math.round(Number(value) * 60);
    }

    const parts =
        /^(?:(\d*\.?\d+)\s*h(?:ours?|rs?)?)?\s*(?:(\d+)\s*m(?:in(?:ute)?s?)?)?$/.exec(
            value,
        );

    if (!parts || (parts[1] === undefined && parts[2] === undefined)) {
        return null;
    }

    return Math.round(Number(parts[1] ?? 0) * 60) + Number(parts[2] ?? 0);
}

/** Minutes as people say them: 75 → "1h 15m", 120 → "2h", 45 → "45m". */
export function formatDuration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return `${rest}m`;
    }

    return rest === 0 ? `${hours}h` : `${hours}h ${rest}m`;
}

function formatDay(date: string | null): string {
    if (!date) {
        return '';
    }

    return new Date(`${date}T00:00:00`).toLocaleDateString(undefined, {
        day: 'numeric',
        month: 'short',
    });
}

/**
 * The time logged on a ticket, against its estimate, and a form to log more.
 * Billable time is charged to the ticket's company and waits for their next
 * invoice.
 */
export default function TicketTimeSection({
    ticketId,
    time,
    customerName,
    estimateMinutes,
}: {
    ticketId: string;
    time: TicketTime;
    customerName: string | null;
    estimateMinutes: number | null;
}) {
    const [composing, setComposing] = useState(false);

    if (!time.can_log && time.entries.length === 0) {
        return null;
    }

    const unbilled = time.entries.reduce(
        (total, entry) =>
            entry.charge && !entry.charge.invoice
                ? total + entry.charge.total_in_cents
                : total,
        0,
    );

    return (
        <section className="space-y-2">
            <div className="flex items-baseline gap-2">
                <h3 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                    Time
                </h3>
                {time.total_minutes > 0 && (
                    <span className="font-mono text-xs text-muted-foreground">
                        {formatDuration(time.total_minutes)}
                        {estimateMinutes
                            ? ` of ${formatDuration(estimateMinutes)}`
                            : ''}
                    </span>
                )}
                {unbilled > 0 && time.currency && (
                    <span className="ml-auto text-xs text-muted-foreground">
                        <span className="font-medium text-info">
                            {formatCents(unbilled, time.currency)}
                        </span>{' '}
                        to bill
                    </span>
                )}
            </div>

            {estimateMinutes && time.total_minutes > 0 ? (
                <EstimateBar
                    logged={time.total_minutes}
                    billable={time.billable_minutes}
                    estimate={estimateMinutes}
                />
            ) : null}

            {time.entries.length > 0 && (
                <ul className="space-y-0.5">
                    {time.entries.map((entry) => (
                        <TimeEntryRow key={entry.id} entry={entry} />
                    ))}
                </ul>
            )}

            {time.can_log &&
                (composing ? (
                    <LogTimeForm
                        ticketId={ticketId}
                        time={time}
                        customerName={customerName}
                        onClose={() => setComposing(false)}
                    />
                ) : (
                    <button
                        type="button"
                        onClick={() => setComposing(true)}
                        className="flex h-8 w-full items-center gap-2 rounded-md px-2 text-sm text-subtle-foreground hover:bg-accent/60 hover:text-foreground"
                    >
                        <Plus className="size-4 shrink-0" />
                        Log time
                    </button>
                ))}
        </section>
    );
}

/**
 * Time logged against the estimate: billable time in the accent, the rest
 * in a softer shade, and the bar turns amber once the estimate is passed.
 */
function EstimateBar({
    logged,
    billable,
    estimate,
}: {
    logged: number;
    billable: number;
    estimate: number;
}) {
    const over = logged > estimate;
    const scale = Math.max(logged, estimate);

    return (
        <div
            role="img"
            aria-label={`${formatDuration(logged)} logged of a ${formatDuration(estimate)} estimate`}
            className="flex h-1.5 overflow-hidden rounded-full bg-muted"
        >
            <span
                className={cn('h-full', over ? 'bg-warning' : 'bg-primary')}
                style={{ width: `${(billable / scale) * 100}%` }}
            />
            <span
                className={cn(
                    'h-full',
                    over ? 'bg-warning/45' : 'bg-primary/35',
                )}
                style={{ width: `${((logged - billable) / scale) * 100}%` }}
            />
        </div>
    );
}

function TimeEntryRow({ entry }: { entry: TimeEntryItem }) {
    const remove = () =>
        router.delete(destroy.url(entry.id), {
            only: RELOAD,
            preserveScroll: true,
            preserveState: true,
            onError: (errors) => {
                const message = Object.values(errors)[0];

                if (message) {
                    toast.error(message);
                }
            },
        });

    return (
        <li className="group flex min-h-9 items-center gap-2.5 rounded-md px-2 py-1 text-sm hover:bg-accent/60">
            <AssigneeAvatar name={entry.user_name} />
            <span className="min-w-0 flex-1 truncate">
                {entry.note ?? (
                    <span className="text-muted-foreground">
                        {entry.user_name ?? 'Someone'} worked on this
                    </span>
                )}
            </span>
            <span className="shrink-0 text-xs text-subtle-foreground">
                {formatDay(entry.worked_on)}
            </span>
            <span className="w-14 shrink-0 text-right font-mono text-[13px] font-medium tabular-nums">
                {formatDuration(entry.minutes)}
            </span>
            <BillingTag entry={entry} />
            <span className="flex w-4 shrink-0 justify-end">
                {entry.can_delete && (
                    <button
                        type="button"
                        aria-label={`Delete ${formatDuration(entry.minutes)}`}
                        onClick={remove}
                        className="text-subtle-foreground opacity-0 group-hover:opacity-100 hover:text-destructive focus-visible:opacity-100"
                    >
                        <Trash2 className="size-3.5" />
                    </button>
                )}
            </span>
        </li>
    );
}

/** What the time comes to and where it is: to bill, billed, or not billed. */
function BillingTag({ entry }: { entry: TimeEntryItem }) {
    const base =
        'w-28 shrink-0 truncate rounded-full px-2 py-0.5 text-center text-xs tabular-nums';

    if (!entry.billable) {
        return (
            <span className={cn(base, 'text-subtle-foreground')}>
                Not billed
            </span>
        );
    }

    if (!entry.charge) {
        return (
            <span className={cn(base, 'bg-muted text-muted-foreground')}>
                Charge removed
            </span>
        );
    }

    const amount = formatCents(
        entry.charge.total_in_cents,
        entry.charge.currency,
    );

    return entry.charge.invoice ? (
        <span
            className={cn(base, 'bg-success/10 text-success')}
            title={`Billed on ${entry.charge.invoice.reference}`}
        >
            {amount} · {entry.charge.invoice.reference}
        </span>
    ) : (
        <span
            className={cn(base, 'bg-info/10 font-medium text-info')}
            title="Waiting for the next invoice"
        >
            {amount}
        </span>
    );
}

function LogTimeForm({
    ticketId,
    time,
    customerName,
    onClose,
}: {
    ticketId: string;
    time: TicketTime;
    customerName: string | null;
    onClose: () => void;
}) {
    const durationRef = useRef<HTMLInputElement>(null);
    const [duration, setDuration] = useState('');
    const [note, setNote] = useState('');
    const [workedOn, setWorkedOn] = useState(today);
    const [billable, setBillable] = useState(false);
    const [productId, setProductId] = useState(
        () => time.products[0]?.id ?? '',
    );
    const [hourlyPrice, setHourlyPrice] = useState('');
    const [errors, setErrors] = useState<Record<string, string>>({});
    const [processing, setProcessing] = useState(false);

    useEffect(() => durationRef.current?.focus(), []);

    const minutes = parseDuration(duration);
    const product = time.products.find((option) => option.id === productId);
    const hourlyCents =
        hourlyPrice.trim() !== '' && Number.isFinite(Number(hourlyPrice))
            ? Math.round(Number(hourlyPrice) * 100)
            : (product?.price_in_cents ?? null);
    const amount =
        billable && minutes && hourlyCents !== null
            ? Math.round((hourlyCents * minutes) / 60)
            : null;
    const currency = time.currency ?? undefined;

    const submit = () => {
        if (minutes === null || minutes <= 0) {
            setErrors({ minutes: 'Say how long it took, such as 1h 15m.' });
            durationRef.current?.focus();

            return;
        }

        router.post(
            store.url(ticketId),
            {
                minutes,
                note,
                worked_on: workedOn,
                billable,
                product_id: billable ? productId : '',
                hourly_price: billable ? hourlyPrice : '',
            },
            {
                only: RELOAD,
                preserveScroll: true,
                preserveState: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (next) => setErrors(next),
                onSuccess: () => {
                    setErrors({});
                    onClose();
                },
            },
        );
    };

    const error =
        errors.minutes ??
        errors.hourly_price ??
        errors.hourly_price_in_cents ??
        errors.billable ??
        errors.product_id ??
        errors.worked_on ??
        errors.note;

    return (
        <form
            className="overflow-hidden rounded-lg border bg-card shadow-xs focus-within:border-input focus-within:ring-[3px] focus-within:ring-ring/30"
            onSubmit={(event) => {
                event.preventDefault();
                submit();
            }}
            onKeyDown={(event) => {
                if (event.key === 'Escape') {
                    event.stopPropagation();
                    onClose();
                }
            }}
        >
            <div className="space-y-3 p-3">
                <div className="flex flex-wrap items-center gap-2">
                    <Input
                        ref={durationRef}
                        value={duration}
                        onChange={(event) => setDuration(event.target.value)}
                        placeholder="1h 15m"
                        aria-label="Time spent"
                        aria-invalid={Boolean(errors.minutes)}
                        className="h-9 w-28 font-mono text-[15px] font-medium"
                    />
                    <div className="flex gap-1">
                        {QUICK_TIMES.map((quick) => (
                            <button
                                key={quick}
                                type="button"
                                onClick={() =>
                                    setDuration(formatDuration(quick))
                                }
                                className={cn(
                                    'h-7 rounded-full border px-2.5 font-mono text-xs transition-colors',
                                    minutes === quick
                                        ? 'border-primary bg-primary/10 text-primary'
                                        : 'border-border text-muted-foreground hover:border-border-strong hover:text-foreground',
                                )}
                            >
                                {formatDuration(quick)}
                            </button>
                        ))}
                    </div>
                    <Input
                        type="date"
                        value={workedOn}
                        onChange={(event) => setWorkedOn(event.target.value)}
                        aria-label="Day worked"
                        className="ml-auto h-7 w-auto border-transparent bg-transparent px-1.5 text-xs text-muted-foreground shadow-none hover:border-border"
                    />
                </div>

                <Input
                    value={note}
                    onChange={(event) => setNote(event.target.value)}
                    placeholder="What was done"
                    aria-label="What was done"
                    maxLength={200}
                    className="h-9"
                />

                {time.can_bill ? (
                    <div className="space-y-3">
                        <ToggleGroup
                            type="single"
                            variant="segmented"
                            value={billable ? 'bill' : 'free'}
                            onValueChange={(value) =>
                                value && setBillable(value === 'bill')
                            }
                            aria-label="Whether the time is billed"
                            className="w-fit"
                        >
                            <ToggleGroupItem value="free">
                                Not billable
                            </ToggleGroupItem>
                            <ToggleGroupItem value="bill">
                                Bill {customerName ?? 'the company'}
                            </ToggleGroupItem>
                        </ToggleGroup>

                        {billable && (
                            <div className="flex flex-wrap items-center gap-2">
                                {time.products.length > 0 && (
                                    <NativeSelect
                                        value={productId}
                                        onChange={(event) =>
                                            setProductId(event.target.value)
                                        }
                                        aria-label="Product to bill it as"
                                        className="w-auto max-w-52"
                                    >
                                        <option value="">Typed in</option>
                                        {time.products.map((option) => (
                                            <option
                                                key={option.id}
                                                value={option.id}
                                            >
                                                {option.name}
                                            </option>
                                        ))}
                                    </NativeSelect>
                                )}
                                <div className="relative">
                                    <Input
                                        inputMode="decimal"
                                        value={hourlyPrice}
                                        onChange={(event) =>
                                            setHourlyPrice(event.target.value)
                                        }
                                        placeholder={
                                            product
                                                ? (
                                                      product.price_in_cents /
                                                      100
                                                  ).toFixed(2)
                                                : '0.00'
                                        }
                                        aria-label={`Hourly price in ${time.currency ?? ''}`}
                                        aria-invalid={Boolean(
                                            errors.hourly_price,
                                        )}
                                        className="h-control-md w-36 pr-14 tabular-nums"
                                    />
                                    <span className="pointer-events-none absolute inset-y-0 right-2.5 flex items-center text-xs text-muted-foreground">
                                        {time.currency}/h
                                    </span>
                                </div>
                                {amount !== null && minutes && (
                                    <span className="ml-auto text-sm text-muted-foreground tabular-nums">
                                        {formatDuration(minutes)} ×{' '}
                                        {formatCents(hourlyCents, currency)} ={' '}
                                        <span className="font-semibold text-foreground">
                                            {formatCents(amount, currency)}
                                        </span>
                                    </span>
                                )}
                            </div>
                        )}
                    </div>
                ) : (
                    !customerName && (
                        <p className="text-xs text-muted-foreground">
                            Choose the ticket&apos;s company to bill time to it.
                        </p>
                    )
                )}

                <InputError message={error} />
            </div>

            <div className="flex items-center justify-between gap-2 border-t bg-muted/40 px-3 py-2">
                <span className="text-xs text-subtle-foreground">
                    {billable
                        ? `Goes on ${customerName ?? 'their'}'s next invoice`
                        : 'Counted, not billed'}
                </span>
                <div className="flex gap-1.5">
                    <Button
                        type="button"
                        variant="ghost"
                        size="sm"
                        onClick={onClose}
                    >
                        Cancel
                    </Button>
                    <Button type="submit" size="sm" disabled={processing}>
                        {minutes
                            ? `Log ${formatDuration(minutes)}`
                            : 'Log time'}
                    </Button>
                </div>
            </div>
        </form>
    );
}
