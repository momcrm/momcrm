import { router } from '@inertiajs/react';
import {
    ExternalLink,
    FileText,
    Inbox,
    Pencil,
    Plus,
    Trash2,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import { toast } from 'sonner';
import BillingDone from '@/components/billing/billing-done';
import {
    KindBadge,
    thisMonth,
    TickList,
    TickRow,
} from '@/components/billing/billing-lines';
import BillingPanel, { BillingEmpty } from '@/components/billing/billing-panel';
import ChargeDialog from '@/components/charges/charge-dialog';
import InputError from '@/components/input-error';
import { useInvoiceDialog } from '@/components/invoices/invoice-dialog';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { formatCents } from '@/lib/money';
import { destroy } from '@/routes/charges';
import { bill } from '@/routes/customers';
import type { Charge, Product } from '@/types';

const STEPS = [
    { title: 'Verify', description: 'Verify invoice items' },
    { title: 'Completed', description: 'Billing completed' },
];

const dateFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
});

/**
 * Combine Invoice Items, as Amphora's: the lines waiting to be invoiced (from
 * Single Service Billing, Product Billing or a one-off charge), ticked,
 * each editable, combined into one invoice.
 */
export default function CombineBilling({
    customerId,
    currency,
    waiting,
    products,
    canInvoice,
    canCharge,
}: {
    customerId: string;
    currency: string;
    waiting: Charge[];
    products: Product[];
    canInvoice: boolean;
    canCharge: boolean;
}) {
    const [step, setStep] = useState(1);
    const [ticked, setTicked] = useState<Set<string>>(
        () => new Set(waiting.map((charge) => charge.id)),
    );
    const [editing, setEditing] = useState<Charge | 'new' | null>(null);
    const [invoiceId, setInvoiceId] = useState<string | null>(null);
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);
    const { openInvoice } = useInvoiceDialog();
    const waitingKey = waiting.map((charge) => charge.id).join(',');

    useEffect(() => {
        setTicked(new Set(waiting.map((charge) => charge.id)));
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [waitingKey]);

    const picked = waiting.filter((charge) => ticked.has(charge.id));
    const total = picked.reduce(
        (sum, charge) => sum + charge.total_in_cents,
        0,
    );

    const create = () => {
        // Bill up to the latest of the lines picked, so a line dated next
        // month is still included.
        const month = picked
            .map((charge) => (charge.charged_on ?? '').slice(0, 7))
            .reduce(
                (latest, item) => (item > latest ? item : latest),
                thisMonth(),
            );

        router.post(
            bill.url(customerId),
            {
                month,
                line_keys: picked.map((charge) => `charge:${charge.id}`),
            },
            {
                preserveScroll: true,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
                onError: (errors) => setError(Object.values(errors)[0]),
                onFlash: (flash) => {
                    const id = flash.invoiceId as string | undefined;

                    if (id) {
                        setInvoiceId(id);
                        setStep(2);
                    }
                },
            },
        );
    };

    const remove = (charge: Charge) =>
        router.delete(destroy.url(charge.id), {
            preserveScroll: true,
            onError: (errors) => {
                const message = Object.values(errors)[0];

                if (message) {
                    toast.error(message);
                }
            },
        });

    const toggleOne = (id: string, isOn: boolean) =>
        setTicked((current) => {
            const next = new Set(current);

            if (isOn) {
                next.add(id);
            } else {
                next.delete(id);
            }

            return next;
        });

    const addLine = canCharge && (
        <Button variant="outline" onClick={() => setEditing('new')}>
            <Plus />
            Add line
        </Button>
    );

    return (
        <>
            {step === 2 && invoiceId ? (
                <BillingPanel steps={STEPS} current={2}>
                    <BillingDone
                        title="The invoice was created."
                        actions={
                            <>
                                <Button onClick={() => openInvoice(invoiceId)}>
                                    <ExternalLink />
                                    Invoice details
                                </Button>
                                <Button
                                    variant="outline"
                                    onClick={() => {
                                        setInvoiceId(null);
                                        setStep(1);
                                    }}
                                >
                                    Back to waiting lines
                                </Button>
                            </>
                        }
                    >
                        It is a draft. Open it to check it, then send it.
                    </BillingDone>
                </BillingPanel>
            ) : (
                <BillingPanel
                    steps={STEPS}
                    current={1}
                    actions={
                        waiting.length > 0 && (
                            <>
                                {addLine}
                                {canInvoice && (
                                    <Button
                                        disabled={
                                            processing || picked.length === 0
                                        }
                                        onClick={create}
                                    >
                                        {processing ? (
                                            <Spinner />
                                        ) : (
                                            <FileText />
                                        )}
                                        Create invoice
                                    </Button>
                                )}
                            </>
                        )
                    }
                >
                    <div className="space-y-3">
                        {waiting.length === 0 ? (
                            <BillingEmpty
                                icon={Inbox}
                                title="Nothing is waiting"
                                action={addLine}
                            >
                                Add lines with Single Service Billing or Product
                                Billing, or by hand.
                            </BillingEmpty>
                        ) : (
                            <TickList
                                id="waiting"
                                label="Waiting lines"
                                count={waiting.length}
                                tickedCount={picked.length}
                                onToggleAll={(isOn) =>
                                    setTicked(
                                        isOn
                                            ? new Set(
                                                  waiting.map(
                                                      (charge) => charge.id,
                                                  ),
                                              )
                                            : new Set(),
                                    )
                                }
                                footer={
                                    <>
                                        <span>Total before tax</span>
                                        <span className="text-sm font-semibold text-foreground tabular-nums">
                                            {formatCents(total, currency)}
                                        </span>
                                    </>
                                }
                            >
                                {waiting.map((charge) => (
                                    <TickRow
                                        key={charge.id}
                                        id={`waiting-${charge.id}`}
                                        isTicked={ticked.has(charge.id)}
                                        onToggle={(isOn) =>
                                            toggleOne(charge.id, isOn)
                                        }
                                        title={
                                            <>
                                                {charge.description}
                                                {charge.quantity > 1 &&
                                                    ` × ${charge.quantity}`}
                                            </>
                                        }
                                        detail={
                                            <>
                                                <KindBadge
                                                    kind={
                                                        charge.service_id
                                                            ? 'Service period'
                                                            : charge.product_id
                                                              ? 'Product'
                                                              : 'One-off charge'
                                                    }
                                                />
                                                {charge.charged_on &&
                                                    dateFormatter.format(
                                                        new Date(
                                                            charge.charged_on,
                                                        ),
                                                    )}
                                            </>
                                        }
                                        amount={formatCents(
                                            charge.total_in_cents,
                                            charge.currency,
                                        )}
                                        actions={
                                            canCharge && (
                                                <span className="flex">
                                                    <Button
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        aria-label={`Edit ${charge.description}`}
                                                        onClick={() =>
                                                            setEditing(charge)
                                                        }
                                                    >
                                                        <Pencil />
                                                    </Button>
                                                    <Button
                                                        variant="ghost"
                                                        size="icon-sm"
                                                        aria-label={`Delete ${charge.description}`}
                                                        onClick={() =>
                                                            remove(charge)
                                                        }
                                                    >
                                                        <Trash2 />
                                                    </Button>
                                                </span>
                                            )
                                        }
                                    />
                                ))}
                            </TickList>
                        )}
                        <InputError message={error} />
                    </div>
                </BillingPanel>
            )}

            <ChargeDialog
                key={
                    editing === null
                        ? 'closed'
                        : editing === 'new'
                          ? 'new'
                          : editing.id
                }
                open={editing !== null}
                onOpenChange={(open) => !open && setEditing(null)}
                customerId={customerId}
                currency={currency}
                products={products}
                charge={editing && editing !== 'new' ? editing : undefined}
            />
        </>
    );
}
