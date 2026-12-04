import { Head, Link } from '@inertiajs/react';
import { CalendarClock, Combine, Layers, Package } from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import CombineBilling from '@/components/billing/combine-billing';
import MultipleBilling from '@/components/billing/multiple-billing';
import ProductBilling from '@/components/billing/product-billing';
import SingleBilling from '@/components/billing/single-billing';
import { TabHeader } from '@/components/customers/workspace-tab';
import InvoiceDialog from '@/components/invoices/invoice-dialog';
import { useWorkspaceBreadcrumbs } from '@/layouts/customer/layout';
import { formatCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import { billing } from '@/routes/customers';
import type {
    Charge,
    CustomerWorkspace,
    Option,
    Product,
    Service,
} from '@/types';

type Page = 'multiple' | 'single' | 'product' | 'combine';

/** How each way to bill is shown in the picker along the top. */
const MODES: Record<Page, { icon: LucideIcon; description: string }> = {
    multiple: {
        icon: Layers,
        description: 'Invoice their services for a month in one go.',
    },
    single: {
        icon: CalendarClock,
        description: "Queue one service's next period as a waiting line.",
    },
    product: {
        icon: Package,
        description: 'Queue a product as a waiting line.',
    },
    combine: {
        icon: Combine,
        description: 'Turn waiting lines into one invoice.',
    },
};

/**
 * A customer's Billing tab, as Amphora's company Billing section: Multiple
 * Service Billing makes an invoice from their services; Single Service
 * Billing and Product Billing add lines that wait; Combine Invoice Items
 * makes an invoice from the waiting lines.
 */
export default function CustomerBilling({
    workspace,
    page,
    pages,
    month,
    services,
    products,
    waiting,
    can,
}: {
    workspace: CustomerWorkspace;
    page: Page;
    pages: Option[];
    month: string;
    services: Service[];
    products: Product[];
    waiting: Charge[];
    can: { invoice: boolean; charge: boolean };
}) {
    const { customer } = workspace;
    const waitingTotal = waiting.reduce(
        (sum, charge) => sum + charge.total_in_cents,
        0,
    );
    useWorkspaceBreadcrumbs(customer, {
        title: 'Billing',
        href: billing({ customer: customer.id }),
    });

    return (
        <>
            <Head title={`${customer.name} · Billing`} />
            <TabHeader
                title="Billing"
                description={
                    <>
                        Billed in {customer.currency} ·{' '}
                        {services.length === 0
                            ? 'No services on a rate'
                            : services.length === 1
                              ? '1 service on a rate'
                              : `${services.length} services on a rate`}
                        {waiting.length > 0 && (
                            <>
                                {' · '}
                                {waiting.length === 1
                                    ? '1 line'
                                    : `${waiting.length} lines`}{' '}
                                waiting (
                                <span className="tabular-nums">
                                    {formatCents(
                                        waitingTotal,
                                        customer.currency,
                                    )}
                                </span>
                                )
                            </>
                        )}
                    </>
                }
            />

            <nav
                aria-label="Ways to bill"
                className="mb-5 grid gap-2 sm:grid-cols-2 xl:grid-cols-4"
            >
                {pages.map((option) => {
                    const mode = MODES[option.value as Page];
                    const Icon = mode.icon;
                    const isCurrent = page === option.value;
                    const badge =
                        option.value === 'combine' ? waiting.length : 0;

                    return (
                        <Link
                            key={option.value}
                            href={billing({
                                customer: customer.id,
                                page: option.value,
                            })}
                            preserveScroll
                            aria-current={isCurrent ? 'page' : undefined}
                            className={cn(
                                'group flex items-start gap-3 rounded-xl border bg-card p-3 shadow-xs transition-colors hover:border-primary/40 focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none',
                                isCurrent &&
                                    'border-primary ring-1 ring-primary hover:border-primary',
                            )}
                        >
                            <span
                                className={cn(
                                    'flex size-9 shrink-0 items-center justify-center rounded-lg bg-muted text-muted-foreground transition-colors group-hover:text-foreground',
                                    isCurrent &&
                                        'bg-primary text-primary-foreground group-hover:text-primary-foreground',
                                )}
                            >
                                <Icon className="size-4" />
                            </span>
                            <span className="min-w-0 flex-1">
                                <span className="flex items-center gap-2 text-[13px] font-medium">
                                    <span className="truncate">
                                        {option.label}
                                    </span>
                                    {badge > 0 && (
                                        <span className="rounded-full bg-primary/10 px-1.5 text-[11px] text-primary tabular-nums">
                                            {badge}
                                        </span>
                                    )}
                                </span>
                                <span className="mt-0.5 block text-xs leading-snug text-muted-foreground">
                                    {mode.description}
                                </span>
                            </span>
                        </Link>
                    );
                })}
            </nav>

            {page === 'multiple' && (
                <MultipleBilling
                    key="multiple"
                    customerId={customer.id}
                    currency={customer.currency}
                    services={services}
                    defaultMonth={month}
                    canInvoice={can.invoice}
                />
            )}
            {page === 'single' && (
                <SingleBilling
                    key="single"
                    customerId={customer.id}
                    currency={customer.currency}
                    services={services}
                    defaultMonth={month}
                    canCharge={can.charge}
                />
            )}
            {page === 'product' && (
                <ProductBilling
                    key="product"
                    customerId={customer.id}
                    currency={customer.currency}
                    products={products}
                    canCharge={can.charge}
                />
            )}
            {page === 'combine' && (
                <CombineBilling
                    key="combine"
                    customerId={customer.id}
                    currency={customer.currency}
                    waiting={waiting}
                    products={products}
                    canInvoice={can.invoice}
                    canCharge={can.charge}
                />
            )}

            <InvoiceDialog />
        </>
    );
}
