import { Head, Link } from '@inertiajs/react';
import {
    Building2,
    CalendarDays,
    CalendarX2,
    CircleSlash,
    Hash,
    History,
    Info,
    MapPin,
    Pencil,
    PlusCircle,
    Archive,
    Receipt,
    RefreshCw,
    Repeat,
    SlidersHorizontal,
    Tag,
    StickyNote,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import LinkedArticles from '@/components/articles/linked-articles';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import {
    CustomFieldValueView,
    hasCustomFieldValue,
} from '@/components/custom-fields/custom-fields-form';
import { billingPeriodLabel } from '@/components/rates/billing-period';
import { formatDay } from '@/components/services/service-detail';
import SoftBadge from '@/components/soft-badge';
import { Button } from '@/components/ui/button';
import { useServiceBreadcrumbs } from '@/layouts/service/layout';
import { formatCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import { show as showCustomer } from '@/routes/customers';
import { edit } from '@/routes/services';
import type { AttachedArticle, Service, ServiceWorkspace } from '@/types';

/**
 * A card on the overview: a titled header with an icon, and its body.
 */
function Card({
    title,
    icon: Icon,
    action,
    className,
    children,
}: {
    title: string;
    icon: LucideIcon;
    action?: ReactNode;
    className?: string;
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'overflow-hidden rounded-xl border bg-card shadow-xs',
                className,
            )}
        >
            <header className="flex items-center gap-2 border-b px-4 py-2.5">
                <Icon className="size-4 text-muted-foreground" />
                <h2 className="flex-1 text-sm font-medium">{title}</h2>
                {action}
            </header>
            {children}
        </section>
    );
}

/**
 * Why a service is not billed, or null when it is.
 */
function notBilledReason(service: Service): string | null {
    if (!service.rate) {
        return 'It is not on a rate yet. Choose one in Settings to start billing it.';
    }

    if (service.rate.price_in_cents == null) {
        return `${service.rate.name} has no ${service.currency} price, so it can't be billed in ${service.currency}.`;
    }

    if (service.lifecycle !== 'active') {
        return 'It is not billed while it is off. Activate it to bill it again.';
    }

    return null;
}

/**
 * One of the facts along the bottom of the billing card.
 */
function BillingFact({
    icon: Icon,
    label,
    children,
}: {
    icon: LucideIcon;
    label: string;
    children: ReactNode;
}) {
    return (
        <div className="flex min-w-0 items-start gap-2.5 bg-card px-4 py-3">
            <Icon className="mt-0.5 size-4 shrink-0 text-subtle-foreground" />
            <div className="min-w-0">
                <dt className="text-xs text-muted-foreground">{label}</dt>
                <dd className="truncate text-sm font-medium">{children}</dd>
            </div>
        </div>
    );
}

/**
 * What the service costs and how it is billed: its rental per period up
 * front, the next invoice beside it, and when billing starts, how often,
 * whether it renews and when it ends along the bottom.
 */
function BillingCard({
    service,
    canUpdate,
}: {
    service: Service;
    canUpdate: boolean;
}) {
    const period = billingPeriodLabel(
        service.effective_billing_period_in_months,
    );
    const reason = notBilledReason(service);

    return (
        <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
            <div className="flex flex-col gap-5 p-5 @2xl:flex-row @2xl:items-start @2xl:justify-between">
                {reason ? (
                    <div className="flex min-w-0 items-start gap-3">
                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-muted text-muted-foreground">
                            <CircleSlash className="size-5" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-base font-semibold">
                                Not billed
                            </p>
                            <p className="mt-0.5 max-w-md text-[13px] text-muted-foreground">
                                {reason}
                            </p>
                            {canUpdate && !service.rate && (
                                <Button
                                    asChild
                                    size="sm"
                                    variant="outline"
                                    className="mt-3"
                                >
                                    <Link href={edit(service.id)}>
                                        <SlidersHorizontal />
                                        Choose a rate
                                    </Link>
                                </Button>
                            )}
                        </div>
                    </div>
                ) : (
                    <div className="min-w-0">
                        <p className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                            Rental per {period}
                        </p>
                        <p className="mt-1 flex items-baseline gap-2">
                            <span className="text-3xl font-semibold tracking-tight tabular-nums">
                                {formatCents(
                                    service.rental_in_cents ?? 0,
                                    service.currency,
                                )}
                            </span>
                            <span className="text-[13px] text-muted-foreground">
                                before tax
                            </span>
                        </p>
                        <p className="mt-2 flex flex-wrap items-center gap-x-2 gap-y-1 text-[13px] text-muted-foreground">
                            <SoftBadge tone="primary">
                                {service.rate?.name}
                            </SoftBadge>
                            {service.rate?.is_archived && (
                                <SoftBadge tone="neutral">
                                    Archived rate
                                </SoftBadge>
                            )}
                            {service.unit_price_in_cents != null && (
                                <span className="tabular-nums">
                                    {service.quantity} ×{' '}
                                    {formatCents(
                                        service.unit_price_in_cents,
                                        service.currency,
                                    )}
                                </span>
                            )}
                        </p>
                    </div>
                )}

                {service.next_invoice && (
                    <div className="shrink-0 rounded-lg border bg-muted/40 px-4 py-3 @2xl:min-w-56 @2xl:text-right">
                        <p className="flex items-center gap-1.5 text-xs text-muted-foreground @2xl:justify-end">
                            <Receipt className="size-3.5" />
                            Next invoice
                        </p>
                        <p className="mt-1 text-lg font-semibold tabular-nums">
                            {formatCents(
                                service.next_invoice.total_in_cents,
                                service.currency,
                            )}
                        </p>
                        <p className="text-xs text-muted-foreground tabular-nums">
                            {formatDay(service.next_invoice.starts_on)} –{' '}
                            {formatDay(service.next_invoice.ends_on)}
                        </p>
                    </div>
                )}
            </div>

            <dl className="grid grid-cols-2 gap-px border-t bg-border @2xl:grid-cols-4">
                <BillingFact icon={CalendarDays} label="Billing starts">
                    {formatDay(service.billing_starts_on)}
                </BillingFact>
                <BillingFact icon={Repeat} label="Billed">
                    Every {period}
                    {service.billing_period_in_months == null &&
                        service.rate && (
                            <span className="font-normal text-muted-foreground">
                                {' '}
                                · as the rate
                            </span>
                        )}
                </BillingFact>
                <BillingFact icon={RefreshCw} label="Renews by itself">
                    {service.auto_renew ? 'Yes' : 'No'}
                </BillingFact>
                <BillingFact icon={CalendarX2} label="Expires">
                    {service.ends_on ? (
                        formatDay(service.ends_on)
                    ) : (
                        <span className="font-normal text-muted-foreground">
                            No end date
                        </span>
                    )}
                </BillingFact>
            </dl>
        </section>
    );
}

/**
 * A row of the details card: an icon and label on the left, the value on
 * the right, or "Not set" when there is none.
 */
function DetailRow({
    icon: Icon,
    label,
    children,
}: {
    icon: LucideIcon;
    label: string;
    children: ReactNode;
}) {
    const isEmpty =
        children === null || children === undefined || children === '';

    return (
        <div className="grid grid-cols-[minmax(0,10rem)_minmax(0,1fr)] items-center gap-3 px-4 py-2.5 text-sm">
            <dt className="flex min-w-0 items-center gap-2 text-muted-foreground">
                <Icon className="size-4 shrink-0 text-subtle-foreground" />
                <span className="truncate">{label}</span>
            </dt>
            <dd
                className={cn(
                    'min-w-0 truncate',
                    isEmpty && 'text-subtle-foreground',
                )}
            >
                {isEmpty ? 'Not set' : children}
            </dd>
        </div>
    );
}

/**
 * A step of the record card's timeline.
 */
function TimelineStep({
    icon: Icon,
    label,
    day,
    isLast,
}: {
    icon: LucideIcon;
    label: string;
    day: string | null;
    isLast: boolean;
}) {
    return (
        <li className="relative flex gap-3 pb-4 last:pb-0">
            {!isLast && (
                <span
                    aria-hidden
                    className="absolute top-7 bottom-0 left-3.5 w-px bg-border"
                />
            )}
            <span className="relative flex size-7 shrink-0 items-center justify-center rounded-full border bg-card text-muted-foreground">
                <Icon className="size-3.5" />
            </span>
            <div className="min-w-0 pt-0.5">
                <p className="text-sm font-medium">{label}</p>
                <p className="text-xs text-muted-foreground tabular-nums">
                    {formatDay(day)}
                </p>
            </div>
        </li>
    );
}

export default function ServiceOverview({
    workspace,
    articles,
    dates,
}: {
    workspace: ServiceWorkspace;
    /** Knowledge base articles attached to the service. */
    articles: AttachedArticle[];
    dates: { created_at: string | null; updated_at: string | null };
}) {
    const { service, customer, location, contact } = workspace;
    useServiceBreadcrumbs(workspace);
    const customFields = useCustomFields('service').filter((field) =>
        hasCustomFieldValue(field, service.custom_fields[field.id]),
    );
    const canUpdate = Boolean(workspace.can.update);

    const timeline = [
        { icon: PlusCircle, label: 'Added', day: dates.created_at },
        { icon: Pencil, label: 'Last changed', day: dates.updated_at },
        ...(service.archived_at
            ? [{ icon: Archive, label: 'Archived', day: service.archived_at }]
            : []),
    ];

    return (
        <>
            <Head title={service.name} />

            <div className="@container flex flex-col gap-4">
                <BillingCard service={service} canUpdate={canUpdate} />

                <div className="grid min-w-0 items-start gap-4 @3xl:grid-cols-[minmax(0,1fr)_15rem]">
                    <div className="flex min-w-0 flex-col gap-4">
                        <Card
                            title="Details"
                            icon={Info}
                            action={
                                canUpdate && (
                                    <Button
                                        asChild
                                        size="sm"
                                        variant="ghost"
                                        className="-my-1 h-7"
                                    >
                                        <Link href={edit(service.id)}>
                                            <Pencil />
                                            Edit
                                        </Link>
                                    </Button>
                                )
                            }
                        >
                            <dl className="divide-y">
                                <DetailRow icon={Building2} label="Company">
                                    <Link
                                        href={showCustomer(customer.id)}
                                        className="font-medium hover:underline"
                                    >
                                        {customer.name}
                                    </Link>
                                </DetailRow>
                                <DetailRow icon={MapPin} label="Location">
                                    {location?.name}
                                </DetailRow>
                                <DetailRow icon={UserRound} label="Contact">
                                    {contact?.name}
                                </DetailRow>
                                <DetailRow icon={Hash} label="Short name">
                                    {service.short_name && (
                                        <span className="font-mono text-[13px]">
                                            {service.short_name}
                                        </span>
                                    )}
                                </DetailRow>
                                {customFields.map((field) => (
                                    <DetailRow
                                        key={field.id}
                                        icon={Tag}
                                        label={field.name}
                                    >
                                        <CustomFieldValueView
                                            field={field}
                                            value={
                                                service.custom_fields[field.id]
                                            }
                                        />
                                    </DetailRow>
                                ))}
                            </dl>
                        </Card>

                        {service.note && (
                            <Card title="Note" icon={StickyNote}>
                                <p className="px-4 py-3 text-sm leading-relaxed whitespace-pre-line">
                                    {service.note}
                                </p>
                            </Card>
                        )}

                        <LinkedArticles
                            target="service"
                            recordId={service.id}
                            articles={articles}
                            canEdit={canUpdate}
                            reload={['articles']}
                        />
                    </div>

                    <Card title="Record" icon={History}>
                        <ol className="p-4">
                            {timeline.map((step, index) => (
                                <TimelineStep
                                    key={step.label}
                                    icon={step.icon}
                                    label={step.label}
                                    day={step.day}
                                    isLast={index === timeline.length - 1}
                                />
                            ))}
                        </ol>
                    </Card>
                </div>
            </div>
        </>
    );
}
