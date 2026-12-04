import { Form, Link } from '@inertiajs/react';
import {
    ArrowLeft,
    ArrowRight,
    Check,
    Combine,
    Package,
    Plus,
} from 'lucide-react';
import { useState } from 'react';
import BillingDone from '@/components/billing/billing-done';
import BillingPanel, { BillingEmpty } from '@/components/billing/billing-panel';
import FormField from '@/components/form-field';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { formatCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import { store } from '@/routes/charges';
import { billing } from '@/routes/customers';
import type { Product } from '@/types';

const STEPS = [
    { title: 'Parameters', description: 'Select product' },
    { title: 'Verify', description: 'Verify invoice item' },
    { title: 'Completed', description: 'Billing completed' },
];

/** Today as YYYY-MM-DD in the browser's time zone. */
function today(): string {
    const now = new Date();
    const pad = (value: number) => String(value).padStart(2, '0');

    return `${now.getFullYear()}-${pad(now.getMonth() + 1)}-${pad(now.getDate())}`;
}

/**
 * Product Billing, as Amphora's: pick a product, check or change its line,
 * and add it as a line that waits to be combined into an invoice.
 */
export default function ProductBilling({
    customerId,
    currency,
    products,
    canCharge,
}: {
    customerId: string;
    currency: string;
    products: Product[];
    canCharge: boolean;
}) {
    const priced = products.filter((product) =>
        product.prices.some((price) => price.currency === currency),
    );
    const [step, setStep] = useState(1);
    const [product, setProduct] = useState<Product | null>(null);
    const priceOf = (choice: Product) =>
        choice.prices.find((price) => price.currency === currency)
            ?.price_in_cents ?? 0;

    if (priced.length === 0) {
        return (
            <BillingPanel steps={STEPS} current={1}>
                <BillingEmpty icon={Package} title="No products to bill">
                    No products are priced in {currency}. Add them under
                    Settings → Products.
                </BillingEmpty>
            </BillingPanel>
        );
    }

    if (step === 3) {
        return (
            <BillingPanel steps={STEPS} current={3}>
                <BillingDone
                    title={`${product?.name ?? 'The product'} is waiting to be invoiced.`}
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
                                onClick={() => {
                                    setProduct(null);
                                    setStep(1);
                                }}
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

    if (step === 2 && product) {
        return (
            <Form
                {...store.form()}
                options={{ preserveScroll: true }}
                onSuccess={() => setStep(3)}
            >
                {({ errors, processing }) => (
                    <BillingPanel
                        steps={STEPS}
                        current={2}
                        actions={
                            <>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => setStep(1)}
                                >
                                    <ArrowLeft />
                                    Back
                                </Button>
                                {canCharge && (
                                    <SubmitButton
                                        icon={Plus}
                                        processing={processing}
                                    >
                                        Add to waiting lines
                                    </SubmitButton>
                                )}
                            </>
                        }
                    >
                        <input
                            type="hidden"
                            name="customer_id"
                            value={customerId}
                        />
                        <input
                            type="hidden"
                            name="product_id"
                            value={product.id}
                        />
                        <div className="max-w-2xl space-y-5">
                            <div className="flex items-center gap-3">
                                <span className="flex size-10 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-primary">
                                    <Package className="size-5" />
                                </span>
                                <div className="min-w-0">
                                    <p className="truncate text-sm font-medium">
                                        {product.name}
                                    </p>
                                    <p className="text-xs text-muted-foreground tabular-nums">
                                        {formatCents(
                                            priceOf(product),
                                            currency,
                                        )}{' '}
                                        each · change the line below if it
                                        differs
                                    </p>
                                </div>
                            </div>
                            <FormField
                                id="product-line-description"
                                label="Description"
                                error={errors.description}
                            >
                                <Input
                                    id="product-line-description"
                                    name="description"
                                    defaultValue={product.name}
                                    required
                                />
                            </FormField>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <FormField
                                    id="product-line-quantity"
                                    label="Quantity"
                                    error={errors.quantity}
                                >
                                    <Input
                                        id="product-line-quantity"
                                        name="quantity"
                                        type="number"
                                        min={1}
                                        defaultValue={1}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="product-line-price"
                                    label={`Price (${currency})`}
                                    error={errors.unit_price_in_cents}
                                >
                                    <Input
                                        id="product-line-price"
                                        name="unit_price"
                                        type="number"
                                        inputMode="decimal"
                                        step="0.01"
                                        min="0"
                                        defaultValue={(
                                            priceOf(product) / 100
                                        ).toFixed(2)}
                                        required
                                    />
                                </FormField>
                                <FormField
                                    id="product-line-date"
                                    label="Date"
                                    error={errors.charged_on}
                                >
                                    <Input
                                        id="product-line-date"
                                        name="charged_on"
                                        type="date"
                                        defaultValue={today()}
                                        required
                                    />
                                </FormField>
                            </div>
                        </div>
                    </BillingPanel>
                )}
            </Form>
        );
    }

    return (
        <BillingPanel
            steps={STEPS}
            current={1}
            summary={
                product ? (
                    <>
                        <span className="font-medium text-foreground">
                            {product.name}
                        </span>{' '}
                        ·{' '}
                        <span className="tabular-nums">
                            {formatCents(priceOf(product), currency)}
                        </span>
                    </>
                ) : (
                    'Pick a product to bill.'
                )
            }
            actions={
                <Button disabled={!product} onClick={() => setStep(2)}>
                    Verify
                    <ArrowRight />
                </Button>
            }
        >
            <div
                role="radiogroup"
                aria-label="Product"
                className="grid gap-2 sm:grid-cols-2 xl:grid-cols-3"
            >
                {priced.map((choice) => {
                    const isPicked = product?.id === choice.id;

                    return (
                        <button
                            key={choice.id}
                            type="button"
                            role="radio"
                            aria-checked={isPicked}
                            onClick={() => setProduct(choice)}
                            onDoubleClick={() => {
                                setProduct(choice);
                                setStep(2);
                            }}
                            className={cn(
                                'group relative flex items-start gap-3 rounded-lg border p-3 text-left transition-colors hover:border-primary/40 hover:bg-muted/40 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                isPicked &&
                                    'border-primary bg-primary/5 ring-1 ring-primary hover:border-primary hover:bg-primary/5',
                            )}
                        >
                            <span
                                className={cn(
                                    'flex size-9 shrink-0 items-center justify-center rounded-md bg-muted text-muted-foreground transition-colors',
                                    isPicked &&
                                        'bg-primary text-primary-foreground',
                                )}
                            >
                                {isPicked ? (
                                    <Check className="size-4" />
                                ) : (
                                    <Package className="size-4" />
                                )}
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="block truncate text-sm font-medium">
                                    {choice.name}
                                </span>
                                <span className="block truncate text-xs text-muted-foreground">
                                    {choice.description || 'No description'}
                                </span>
                            </span>
                            <span className="text-sm font-semibold tabular-nums">
                                {formatCents(priceOf(choice), currency)}
                            </span>
                        </button>
                    );
                })}
            </div>
        </BillingPanel>
    );
}
