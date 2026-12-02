import { Form, Link, router, useHttp, usePage } from '@inertiajs/react';
import { Download, Pencil, Trash2, X } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import { toast } from 'sonner';
import SendPaymentReceiptController from '@/actions/App/Payment/Controllers/SendPaymentReceiptController';
import UpdatePaymentController from '@/actions/App/Payment/Controllers/UpdatePaymentController';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import RecordPaymentDialog from '@/components/payments/record-payment-dialog';
import SendToContactsDialog from '@/components/send-to-contacts-dialog';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Skeleton } from '@/components/ui/skeleton';
import { Spinner } from '@/components/ui/spinner';
import { Textarea } from '@/components/ui/textarea';
import { formatCents } from '@/lib/money';
import { show as showCustomer } from '@/routes/customers';
import { show as showInvoice } from '@/routes/invoices';
import {
    destroy as destroyAllocation,
    update as updateAllocation,
} from '@/routes/payment-allocations';
import { destroy, details, receipt } from '@/routes/payments';
import type { PaymentAllocation, PaymentDetails } from '@/types';

/** The query parameter that keeps a payment open over the page. */
const PAYMENT_PARAM = 'payment';

const dateFormatter = new Intl.DateTimeFormat(undefined, {
    dateStyle: 'medium',
});

function formatDate(value: string | null): string {
    return value ? dateFormatter.format(new Date(value)) : '—';
}

/**
 * Which payment is open over the current page, kept in the URL (?payment=)
 * so it stays open on reload and when the link is shared.
 */
export function usePaymentDialog() {
    const { url } = usePage();
    const openPaymentId = new URL(url, 'http://localhost').searchParams.get(
        PAYMENT_PARAM,
    );

    const setOpenPayment = useCallback((id: string | null) => {
        const next = new URL(window.location.href);

        if (id === null) {
            next.searchParams.delete(PAYMENT_PARAM);
        } else {
            next.searchParams.set(PAYMENT_PARAM, id);
        }

        router.replace({
            url: `${next.pathname}${next.search}`,
            preserveScroll: true,
            preserveState: true,
        });
    }, []);

    const openPayment = useCallback(
        (id: string) => setOpenPayment(id),
        [setOpenPayment],
    );
    const closePayment = useCallback(
        () => setOpenPayment(null),
        [setOpenPayment],
    );

    return { openPaymentId, openPayment, closePayment };
}

function Detail({ label, value }: { label: string; value: React.ReactNode }) {
    return (
        <div className="flex items-baseline justify-between gap-4 py-1.5">
            <dt className="text-muted-foreground">{label}</dt>
            <dd className="text-right font-medium">{value}</dd>
        </div>
    );
}

/**
 * Asks before deleting a payment. The server sends the page back without
 * the payment open over it.
 */
function DeletePayment({
    details: { payment, allocations },
}: {
    details: PaymentDetails;
}) {
    const [open, setOpen] = useState(false);
    const [processing, setProcessing] = useState(false);

    const remove = () =>
        router.delete(destroy.url(payment.id), {
            preserveScroll: true,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
            onSuccess: () => setOpen(false),
        });

    return (
        <>
            <Button variant="outline" size="sm" onClick={() => setOpen(true)}>
                <Trash2 />
                Delete
            </Button>
            <Dialog open={open} onOpenChange={setOpen}>
                <DialogContent>
                    <DialogTitle>
                        Delete {payment.reference_number}?
                    </DialogTitle>
                    <DialogDescription>
                        {allocations.length > 0
                            ? `It comes off ${allocations.map((allocation) => allocation.invoice_reference).join(', ')}, which will be owed again. This can't be undone.`
                            : "This can't be undone."}
                    </DialogDescription>
                    <DialogFooter className="gap-2">
                        <DialogClose asChild>
                            <Button variant="secondary" type="button">
                                Cancel
                            </Button>
                        </DialogClose>
                        <Button
                            variant="destructive"
                            disabled={processing}
                            onClick={remove}
                        >
                            Delete payment
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

/**
 * Changes a payment's amount, when and how it was made, its reference and
 * notes. The amount can't drop below what is applied to invoices.
 */
function EditPayment({
    details: { payment, methods },
    onDone,
}: {
    details: PaymentDetails;
    onDone: (saved: boolean) => void;
}) {
    return (
        <Form
            {...UpdatePaymentController.form(payment.id)}
            options={{ preserveScroll: true, preserveState: true }}
            onSuccess={() => onDone(true)}
            className="space-y-4"
        >
            {({ processing, errors }) => (
                <>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <div className="sm:col-span-2">
                            <FormField
                                id="edit-amount"
                                label={`Amount (${payment.currency})`}
                                hint={
                                    payment.allocated_in_cents > 0
                                        ? `${formatCents(payment.allocated_in_cents, payment.currency)} of it is applied to invoices. Anything more is credit.`
                                        : 'Anything not applied to an invoice is credit.'
                                }
                                error={errors.amount_in_cents}
                            >
                                <Input
                                    id="edit-amount"
                                    name="amount"
                                    type="number"
                                    inputMode="decimal"
                                    step="0.01"
                                    min="0.01"
                                    defaultValue={(
                                        payment.amount_in_cents / 100
                                    ).toFixed(2)}
                                    required
                                />
                            </FormField>
                        </div>
                        <FormField
                            id="edit-paid-on"
                            label="Paid on"
                            error={errors.paid_on}
                        >
                            <Input
                                id="edit-paid-on"
                                name="paid_on"
                                type="date"
                                defaultValue={payment.paid_on ?? ''}
                                required
                            />
                        </FormField>
                        <FormField
                            id="edit-method"
                            label="Method"
                            error={errors.method}
                        >
                            <NativeSelect
                                id="edit-method"
                                name="method"
                                defaultValue={payment.method}
                            >
                                {methods.map((option) => (
                                    <option
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </option>
                                ))}
                            </NativeSelect>
                        </FormField>
                        <div className="sm:col-span-2">
                            <FormField
                                id="edit-reference"
                                label="Reference"
                                error={errors.reference}
                            >
                                <Input
                                    id="edit-reference"
                                    name="reference"
                                    defaultValue={payment.reference ?? ''}
                                />
                            </FormField>
                        </div>
                        <div className="sm:col-span-2">
                            <FormField
                                id="edit-notes"
                                label="Notes"
                                error={errors.notes}
                            >
                                <Textarea
                                    id="edit-notes"
                                    name="notes"
                                    rows={2}
                                    defaultValue={payment.notes ?? ''}
                                />
                            </FormField>
                        </div>
                    </div>
                    <div className="flex justify-end gap-2">
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => onDone(false)}
                        >
                            Cancel
                        </Button>
                        <Button type="submit" disabled={processing}>
                            {processing && <Spinner />}
                            Save
                        </Button>
                    </div>
                </>
            )}
        </Form>
    );
}

/**
 * One invoice a payment went to. Someone who may edit the payment can change
 * how much goes to it, or take the payment off it; either way what comes
 * off is credit.
 */
function AllocationRow({
    allocation,
    currency,
    canUpdate,
    onChanged,
}: {
    allocation: PaymentAllocation;
    currency: string;
    canUpdate: boolean;
    onChanged: () => void;
}) {
    const [isEditing, setIsEditing] = useState(false);
    const [amount, setAmount] = useState('');
    const [error, setError] = useState<string | undefined>();
    const [processing, setProcessing] = useState(false);
    const options = {
        preserveScroll: true,
        preserveState: true,
        onStart: () => setProcessing(true),
        onFinish: () => setProcessing(false),
        onError: (errors: Record<string, string>) =>
            setError(Object.values(errors)[0]),
        onSuccess: () => {
            setIsEditing(false);
            onChanged();
        },
    };

    return (
        <li className="px-3 py-2">
            <div className="flex items-center justify-between gap-3">
                <Link
                    href={showInvoice(allocation.invoice_id)}
                    className="font-mono underline-offset-4 hover:underline"
                >
                    {allocation.invoice_reference}
                </Link>
                {isEditing ? (
                    <form
                        className="flex items-center gap-1.5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            router.put(
                                updateAllocation.url(allocation.id),
                                { amount },
                                options,
                            );
                        }}
                    >
                        <Input
                            aria-label={`Amount for ${allocation.invoice_reference}`}
                            type="number"
                            inputMode="decimal"
                            step="0.01"
                            min="0.01"
                            className="h-8 w-28 text-right tabular-nums"
                            value={amount}
                            onChange={(event) => setAmount(event.target.value)}
                            autoFocus
                        />
                        <Button size="sm" type="submit" disabled={processing}>
                            Save
                        </Button>
                        <Button
                            size="sm"
                            type="button"
                            variant="ghost"
                            onClick={() => {
                                setIsEditing(false);
                                setError(undefined);
                            }}
                        >
                            Cancel
                        </Button>
                    </form>
                ) : (
                    <div className="flex items-center gap-1">
                        <span className="tabular-nums">
                            {formatCents(allocation.amount_in_cents, currency)}
                        </span>
                        {canUpdate && (
                            <>
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    className="size-7"
                                    aria-label={`Change the amount for ${allocation.invoice_reference}`}
                                    onClick={() => {
                                        setAmount(
                                            (
                                                allocation.amount_in_cents / 100
                                            ).toFixed(2),
                                        );
                                        setError(undefined);
                                        setIsEditing(true);
                                    }}
                                >
                                    <Pencil />
                                </Button>
                                <Button
                                    size="icon"
                                    variant="ghost"
                                    className="size-7"
                                    aria-label={`Take it off ${allocation.invoice_reference}`}
                                    disabled={processing}
                                    onClick={() =>
                                        router.delete(
                                            destroyAllocation.url(
                                                allocation.id,
                                            ),
                                            options,
                                        )
                                    }
                                >
                                    <X />
                                </Button>
                            </>
                        )}
                    </div>
                )}
            </div>
            <InputError message={error} className="mt-1 text-right" />
        </li>
    );
}

/**
 * The payment named in the URL, opened over the page it was picked from:
 * its details, the invoices it paid, and editing or deleting it. Put one on
 * any page that opens payments with usePaymentDialog().
 */
export default function PaymentDialog() {
    const { openPaymentId: paymentId, closePayment } = usePaymentDialog();
    const [loaded, setLoaded] = useState<PaymentDetails | null>(null);
    const [isEditing, setIsEditing] = useState(false);
    const [isApplying, setIsApplying] = useState(false);
    const http = useHttp<Record<string, never>, PaymentDetails>();

    const load = useCallback(
        (id: string) => {
            http.cancel();
            void http
                .get(details.url(id), {
                    // A link to a payment that's gone, or another team's.
                    onHttpException: () => {
                        toast.error("That payment couldn't be found.");
                        closePayment();

                        return false;
                    },
                })
                .then(setLoaded)
                .catch(() => undefined);
        },
        // eslint-disable-next-line react-hooks/exhaustive-deps
        [],
    );

    useEffect(() => {
        setIsEditing(false);

        if (paymentId === null) {
            return;
        }

        setLoaded((current) =>
            current?.payment.id === paymentId ? current : null,
        );
        load(paymentId);
    }, [paymentId, load]);

    const shown =
        loaded && (paymentId === null || loaded.payment.id === paymentId)
            ? loaded
            : null;
    const payment = shown?.payment;
    const money = (cents: number) =>
        formatCents(cents, payment?.currency ?? 'AUD');

    return (
        <Dialog
            open={paymentId !== null}
            onOpenChange={(open) => !open && closePayment()}
        >
            <DialogContent className="max-h-[92vh] sm:max-w-xl">
                <div data-dialog-drag-handle className="pr-8">
                    <DialogTitle className="font-mono text-sm">
                        {payment?.reference_number ?? 'Payment'}
                    </DialogTitle>
                    <DialogDescription className="truncate text-xs">
                        {payment
                            ? `${payment.customer_name ?? ''} · ${formatDate(payment.paid_on)}`
                            : 'Loading…'}
                    </DialogDescription>
                </div>

                <DialogBody>
                    {!shown || !payment ? (
                        <div className="space-y-3">
                            <Skeleton className="h-16 w-full" />
                            <Skeleton className="h-32 w-full" />
                        </div>
                    ) : isEditing ? (
                        <EditPayment
                            details={shown}
                            onDone={(saved) => {
                                setIsEditing(false);

                                if (saved) {
                                    load(payment.id);
                                }
                            }}
                        />
                    ) : (
                        <div className="space-y-6">
                            <div className="rounded-lg bg-muted/60 p-4">
                                <div className="text-xs text-muted-foreground">
                                    Received
                                </div>
                                <div className="text-2xl font-semibold tabular-nums">
                                    {money(payment.amount_in_cents)}
                                </div>
                                <dl className="mt-3 divide-y border-t text-sm">
                                    <Detail
                                        label="Customer"
                                        value={
                                            <Link
                                                href={showCustomer(
                                                    payment.customer_id,
                                                )}
                                                className="underline-offset-4 hover:underline"
                                            >
                                                {payment.customer_name}
                                            </Link>
                                        }
                                    />
                                    <Detail
                                        label="Paid on"
                                        value={formatDate(payment.paid_on)}
                                    />
                                    <Detail
                                        label="Method"
                                        value={payment.method_label}
                                    />
                                    <Detail
                                        label="Reference"
                                        value={payment.reference ?? '—'}
                                    />
                                    {shown.bank_transaction && (
                                        <Detail
                                            label="From bank feed"
                                            value={[
                                                shown.bank_transaction.account,
                                                formatDate(
                                                    shown.bank_transaction
                                                        .posted_on,
                                                ),
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        />
                                    )}
                                    {payment.unallocated_in_cents > 0 && (
                                        <Detail
                                            label="Not applied (credit)"
                                            value={money(
                                                payment.unallocated_in_cents,
                                            )}
                                        />
                                    )}
                                </dl>
                                {payment.notes && (
                                    <p className="mt-3 border-t pt-3 text-sm whitespace-pre-line">
                                        {payment.notes}
                                    </p>
                                )}
                            </div>

                            <section>
                                <h3 className="mb-2 text-sm font-medium">
                                    Invoices paid
                                </h3>
                                {shown.allocations.length === 0 ? (
                                    <p className="text-sm text-muted-foreground">
                                        Not applied to any invoice.
                                    </p>
                                ) : (
                                    <ul className="divide-y rounded-lg border text-sm">
                                        {shown.allocations.map((allocation) => (
                                            <AllocationRow
                                                key={allocation.id}
                                                allocation={allocation}
                                                currency={payment.currency}
                                                canUpdate={
                                                    shown.can.update ?? false
                                                }
                                                onChanged={() =>
                                                    load(payment.id)
                                                }
                                            />
                                        ))}
                                    </ul>
                                )}
                            </section>

                            <div className="flex flex-wrap justify-end gap-2">
                                <Button variant="outline" size="sm" asChild>
                                    <a
                                        href={receipt.url(payment.id, {
                                            query: { download: 1 },
                                        })}
                                    >
                                        <Download />
                                        Receipt
                                    </a>
                                </Button>
                                {shown.can.update && (
                                    <SendToContactsDialog
                                        url={SendPaymentReceiptController.url(
                                            payment.id,
                                        )}
                                        contacts={shown.contacts}
                                        title={`Send receipt ${payment.reference_number}`}
                                        description={`Email the receipt to ${payment.customer_name ?? 'the customer'}'s contacts, with the PDF attached.`}
                                        trigger="Send receipt"
                                    />
                                )}
                                {shown.can.update &&
                                    payment.unallocated_in_cents > 0 && (
                                        <>
                                            <Button
                                                size="sm"
                                                onClick={() =>
                                                    setIsApplying(true)
                                                }
                                            >
                                                Apply to invoices
                                            </Button>
                                            <RecordPaymentDialog
                                                customerId={payment.customer_id}
                                                payment={payment}
                                                open={isApplying}
                                                onOpenChange={setIsApplying}
                                                onRecorded={() =>
                                                    load(payment.id)
                                                }
                                            />
                                        </>
                                    )}
                                {shown.can.delete && (
                                    <DeletePayment details={shown} />
                                )}
                                {shown.can.update && (
                                    <Button
                                        variant="outline"
                                        size="sm"
                                        onClick={() => setIsEditing(true)}
                                    >
                                        <Pencil />
                                        Edit
                                    </Button>
                                )}
                            </div>
                        </div>
                    )}
                </DialogBody>
            </DialogContent>
        </Dialog>
    );
}
