import { Link, router, useHttp } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    CalendarClock,
    CalendarSearch,
    Combine,
    Layers,
    Plus,
} from 'lucide-react';
import { useState } from 'react';
import BillingDone from '@/components/billing/billing-done';
import { KindBadge } from '@/components/billing/billing-lines';
import BillingPanel, { BillingEmpty } from '@/components/billing/billing-panel';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { formatCents } from '@/lib/money';
import { billing } from '@/routes/customers';
import { servicePeriod } from '@/routes/customers/billing';
import { store } from '@/routes/customers/billing/service-period';
import type { BillingLine, Service } from '@/types';

const STEPS = [
    { title: 'Parameters', description: 'Select service and month' },
    { title: 'Verify', description: 'Verify invoice item' },
    { title: 'Completed', description: 'Billing completed' },
];

const dateFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
});

type Preview = { line: BillingLine | null; reason: string | null };

/**
 * Single Service Billing, as Amphora's: bill one service's next period for a
 * month as a line that waits to be combined into an invoice.
 */
export default function SingleBilling({
    customerId,
    currency,
    services,
    defaultMonth,
    canCharge,
}: {
    customerId: string;
    currency: string;
    services: Service[];
    defaultMonth: string;
    canCharge: boolean;
}) {
    const [step, setStep] = useState(1);
    const [serviceId, setServiceId] = useState(services[0]?.id ?? '');
    const [month, setMonth] = useState(defaultMonth);
    const [result, setResult] = useState<Preview | null>(null);
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);
    const http = useHttp<Record<string, never>, Preview>();
    const service = services.find((choice) => choice.id === serviceId);

    const verify = () => {
        setResult(null);
        setError(undefined);
        setStep(2);
        void http
            .get(
                servicePeriod.url(customerId, {
                    query: { service: serviceId, month },
                }),
            )
            .then(setResult)
            .catch(() => undefined);
    };

    const add = () =>
        router.post(
            store.url(customerId),
            { service_id: serviceId, month },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) => setError(Object.values(errors)[0]),
                onSuccess: () => setStep(3),
            },
        );

    if (services.length === 0) {
        return (
            <BillingPanel steps={STEPS} current={1}>
                <BillingEmpty icon={Layers} title="No services to bill">
                    They have no active services on a rate to bill.
                </BillingEmpty>
            </BillingPanel>
        );
    }

    if (step === 3) {
        return (
            <BillingPanel steps={STEPS} current={3}>
                <BillingDone
                    title="The service period is waiting to be invoiced."
                    actions={
                        <>
                            <Button asChild>
                                <Link
                                    href={billing({
                                        customer: customerId,
                                        page: 'combine',
                                    })}
                                >
                                    <Combine />
                                    Combine waiting lines
                                </Link>
                            </Button>
                            <Button
                                variant="outline"
                                onClick={() => setStep(1)}
                            >
                                Bill another
                            </Button>
                        </>
                    }
                >
                    It goes on their next invoice: combine it now, or the
                    monthly run picks it up.
                </BillingDone>
            </BillingPanel>
        );
    }

    if (step === 2) {
        return (
            <BillingPanel
                steps={STEPS}
                current={2}
                actions={
                    <>
                        <Button variant="outline" onClick={() => setStep(1)}>
                            <ArrowLeft />
                            Back
                        </Button>
                        {canCharge && result?.line && (
                            <Button disabled={processing} onClick={add}>
                                {processing ? <Spinner /> : <Plus />}
                                Add to waiting lines
                            </Button>
                        )}
                    </>
                }
            >
                <div className="space-y-3">
                    {result === null ? (
                        <Skeleton className="h-24 w-full" />
                    ) : result.line ? (
                        <div className="flex flex-wrap items-center gap-4 rounded-lg border p-4">
                            <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                <CalendarClock className="size-5" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {result.line.description}
                                </p>
                                <p className="mt-1 flex items-center gap-2 text-xs text-muted-foreground">
                                    <KindBadge kind="Service period" />
                                    {result.line.quantity} ×{' '}
                                    {formatCents(
                                        result.line.unit_price_in_cents,
                                        currency,
                                    )}
                                </p>
                            </div>
                            <div className="text-right">
                                <p className="text-xs text-muted-foreground">
                                    Before tax
                                </p>
                                <p className="text-xl font-semibold tabular-nums">
                                    {formatCents(
                                        result.line.total_in_cents,
                                        currency,
                                    )}
                                </p>
                            </div>
                        </div>
                    ) : (
                        <BillingEmpty
                            icon={CalendarSearch}
                            title="Nothing to bill"
                        >
                            {result.reason}
                        </BillingEmpty>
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
                service?.next_invoice && (
                    <>
                        Next period from{' '}
                        {dateFormatter.format(
                            new Date(service.next_invoice.starts_on),
                        )}{' '}
                        ·{' '}
                        <span className="font-medium text-foreground tabular-nums">
                            {formatCents(
                                service.next_invoice.total_in_cents,
                                currency,
                            )}
                        </span>
                    </>
                )
            }
            actions={
                <Button disabled={!serviceId} onClick={verify}>
                    Verify
                    <ArrowRight />
                </Button>
            }
        >
            <div className="grid max-w-2xl gap-5 sm:grid-cols-[1fr_12rem]">
                <FormField id="single-service" label="Service">
                    <NativeSelect
                        id="single-service"
                        value={serviceId}
                        onChange={(event) => setServiceId(event.target.value)}
                    >
                        {services.map((choice) => (
                            <option key={choice.id} value={choice.id}>
                                {choice.name}
                                {choice.rate ? ` · ${choice.rate.name}` : ''}
                            </option>
                        ))}
                    </NativeSelect>
                </FormField>
                <FormField id="single-month" label="Month">
                    <Input
                        id="single-month"
                        type="month"
                        value={month}
                        onChange={(event) =>
                            event.target.value && setMonth(event.target.value)
                        }
                    />
                </FormField>
            </div>
        </BillingPanel>
    );
}
