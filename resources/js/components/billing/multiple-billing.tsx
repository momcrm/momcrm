import { router, useHttp } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarSearch,
    ExternalLink,
    FileText,
    Layers,
} from 'lucide-react';
import { useState } from 'react';
import BillingDone from '@/components/billing/billing-done';
import BillingLines, {
    TickList,
    TickRow,
} from '@/components/billing/billing-lines';
import BillingPanel, { BillingEmpty } from '@/components/billing/billing-panel';
import InputError from '@/components/input-error';
import { useInvoiceDialog } from '@/components/invoices/invoice-dialog';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { formatCents } from '@/lib/money';
import { bill } from '@/routes/customers';
import { preview } from '@/routes/customers/billing';
import type { CustomerBilling, Service } from '@/types';

const STEPS = [
    { title: 'Parameters', description: 'Select services and month' },
    { title: 'Verify', description: 'Verify invoice items' },
    { title: 'Completed', description: 'Billing completed' },
];

const dateFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
});

/**
 * Multiple Service Billing, as Amphora's: pick services and a month, verify
 * what they are due (with any waiting lines), and draft one invoice.
 */
export default function MultipleBilling({
    customerId,
    currency,
    services,
    defaultMonth,
    canInvoice,
}: {
    customerId: string;
    currency: string;
    services: Service[];
    defaultMonth: string;
    canInvoice: boolean;
}) {
    const [step, setStep] = useState(1);
    const [month, setMonth] = useState(defaultMonth);
    const [picked, setPicked] = useState<Set<string>>(
        () => new Set(services.map((service) => service.id)),
    );
    const [data, setData] = useState<CustomerBilling | null>(null);
    const [ticked, setTicked] = useState<Set<string>>(new Set());
    const [invoiceId, setInvoiceId] = useState<string | null>(null);
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);
    const http = useHttp<Record<string, never>, CustomerBilling>();
    const { openInvoice } = useInvoiceDialog();

    const verify = () => {
        setData(null);
        setError(undefined);
        setStep(2);
        void http
            .get(
                preview.url(customerId, {
                    query: {
                        month,
                        // None picked still has to say so, or it means all.
                        services: picked.size > 0 ? [...picked] : ['none'],
                    },
                }),
            )
            .then((loaded) => {
                setData(loaded);
                setTicked(new Set(loaded.lines.map((line) => line.key)));
            })
            .catch(() => undefined);
    };

    const create = () =>
        router.post(
            bill.url(customerId),
            { month, line_keys: [...ticked] },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) => setError(Object.values(errors)[0]),
                onFlash: (flash) => {
                    const id = flash.invoiceId as string | undefined;

                    if (id) {
                        setInvoiceId(id);
                        setStep(3);
                    }
                },
            },
        );

    const restart = () => {
        setStep(1);
        setData(null);
        setInvoiceId(null);
        setError(undefined);
    };

    const toggle = (set: Set<string>, key: string, isOn: boolean) => {
        const next = new Set(set);

        if (isOn) {
            next.add(key);
        } else {
            next.delete(key);
        }

        return next;
    };

    const lines = data?.lines ?? [];
    const nextDue = services
        .filter((service) => picked.has(service.id))
        .reduce(
            (sum, service) => sum + (service.next_invoice?.total_in_cents ?? 0),
            0,
        );

    if (step === 3 && invoiceId) {
        return (
            <BillingPanel steps={STEPS} current={3}>
                <BillingDone
                    title="The invoice was created."
                    actions={
                        <>
                            <Button onClick={() => openInvoice(invoiceId)}>
                                <ExternalLink />
                                Invoice details
                            </Button>
                            <Button variant="outline" onClick={restart}>
                                Bill again
                            </Button>
                        </>
                    }
                >
                    It is a draft. Open it to check it, then send it.
                </BillingDone>
            </BillingPanel>
        );
    }

    if (step === 2) {
        return (
            <BillingPanel
                steps={STEPS}
                current={2}
                summary={
                    data &&
                    lines.length > 0 &&
                    `Invoice due ${dateFormatter.format(new Date(data.due_on))}`
                }
                actions={
                    <>
                        <Button variant="outline" onClick={() => setStep(1)}>
                            <ArrowLeft />
                            Back
                        </Button>
                        {canInvoice && (
                            <Button
                                disabled={processing || ticked.size === 0}
                                onClick={create}
                            >
                                {processing ? <Spinner /> : <FileText />}
                                Create invoice
                            </Button>
                        )}
                    </>
                }
            >
                <div className="space-y-3">
                    {data === null ? (
                        <div className="space-y-2">
                            <Skeleton className="h-10 w-full" />
                            <Skeleton className="h-14 w-full" />
                            <Skeleton className="h-14 w-full" />
                        </div>
                    ) : lines.length === 0 ? (
                        <BillingEmpty
                            icon={CalendarSearch}
                            title="Nothing to bill"
                        >
                            Nothing is due for those services by the end of that
                            month, and nothing is waiting.
                        </BillingEmpty>
                    ) : (
                        <BillingLines
                            lines={lines}
                            currency={currency}
                            ticked={ticked}
                            onToggle={(key, isOn) =>
                                setTicked((current) =>
                                    toggle(current, key, isOn),
                                )
                            }
                            onToggleAll={(isOn) =>
                                setTicked(
                                    isOn
                                        ? new Set(lines.map((line) => line.key))
                                        : new Set(),
                                )
                            }
                        />
                    )}
                    <InputError message={error} />
                </div>
            </BillingPanel>
        );
    }

    return (
        <BillingPanel
            steps={STEPS}
            current={1}
            summary={
                services.length > 0 && (
                    <>
                        {picked.size} of {services.length} services
                        {nextDue > 0 && (
                            <>
                                {' · '}
                                <span className="font-medium text-foreground tabular-nums">
                                    {formatCents(nextDue, currency)}
                                </span>{' '}
                                next due
                            </>
                        )}
                    </>
                )
            }
            actions={
                <Button onClick={verify}>
                    Verify
                    <ArrowRight />
                </Button>
            }
        >
            <div className="grid gap-5 md:grid-cols-[12rem_1fr]">
                <div className="space-y-2">
                    <Label htmlFor="multiple-month">Month</Label>
                    <Input
                        id="multiple-month"
                        type="month"
                        value={month}
                        onChange={(event) =>
                            event.target.value && setMonth(event.target.value)
                        }
                    />
                    <p className="text-xs text-muted-foreground">
                        Bills what is due by the end of it.
                    </p>
                </div>
                {services.length === 0 ? (
                    <BillingEmpty icon={Layers} title="No services to bill">
                        They have no active services on a rate. Waiting lines
                        can still be invoiced.
                    </BillingEmpty>
                ) : (
                    <TickList
                        id="services"
                        label="Services"
                        count={services.length}
                        tickedCount={picked.size}
                        onToggleAll={(isOn) =>
                            setPicked(
                                isOn
                                    ? new Set(
                                          services.map((service) => service.id),
                                      )
                                    : new Set(),
                            )
                        }
                    >
                        {services.map((service) => (
                            <TickRow
                                key={service.id}
                                id={`service-${service.id}`}
                                isTicked={picked.has(service.id)}
                                onToggle={(isOn) =>
                                    setPicked((current) =>
                                        toggle(current, service.id, isOn),
                                    )
                                }
                                title={service.name}
                                detail={[
                                    service.rate?.name,
                                    service.next_invoice &&
                                        `Next from ${dateFormatter.format(new Date(service.next_invoice.starts_on))}`,
                                ]
                                    .filter(Boolean)
                                    .join(' · ')}
                                amount={
                                    service.next_invoice &&
                                    formatCents(
                                        service.next_invoice.total_in_cents,
                                        currency,
                                    )
                                }
                            />
                        ))}
                    </TickList>
                )}
            </div>
        </BillingPanel>
    );
}
