import { Form, Link, router, usePage } from '@inertiajs/react';
import {
    Check,
    Copy,
    Eye,
    LayoutDashboard,
    Send,
    Settings,
    UserRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import { toast } from 'sonner';
import EmailScore from '@/components/email-preferences/email-score';
import MarketingEmails from '@/components/email-preferences/marketing-emails';
import type { EmailPreference } from '@/components/email-preferences/marketing-emails';
import { SubmitButton } from '@/components/submit-button';
import ConfirmDelete from '@/components/confirm-delete';
import { ContactFields } from '@/components/contacts/contact-fields';
import { useCustomFields } from '@/components/custom-fields/custom-field-input';
import {
    CustomFieldValueView,
    hasCustomFieldValue,
} from '@/components/custom-fields/custom-fields-form';
import LinkedRecords from '@/components/custom-fields/linked-records';
import { dealAmount, useDealStatuses } from '@/components/deals/deal-meta';
import { formatDay } from '@/components/services/service-detail';
import SoftBadge from '@/components/soft-badge';
import { Button } from '@/components/ui/button';
import {
    Sheet,
    SheetContent,
    SheetDescription,
    SheetTitle,
} from '@/components/ui/sheet';
import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import DeleteContactController from '@/actions/App/Contact/Controllers/DeleteContactController';
import UpdateContactController from '@/actions/App/Contact/Controllers/UpdateContactController';
import { portalInvitation, viewInPortal } from '@/routes/contacts';
import {
    link as emailPreferenceLink,
    update as updateEmailPreference,
} from '@/routes/contacts/email-preference';
import { show as showCustomer } from '@/routes/customers';
import { show as showDeal } from '@/routes/deals';
import type {
    Abilities,
    Contact,
    CustomerOption,
    Deal,
    LinkedRecordGroup,
} from '@/types';
import { ChoiceTag } from '@/components/tickets/ticket-meta';

/**
 * The contact open in its sheet, with what links to it.
 */
export type OpenedContact = {
    contact: Contact;
    /** The company the contact is at. */
    customer: CustomerOption;
    can: Abilities;
    /** What the person behind the contact's address said about marketing emails. */
    emailPreference: EmailPreference;
    /** The points the contact's address has earned with marketing emails. */
    emailScore: number;
    /** Whether they may open the portal as this contact (owners and admins). */
    canViewInPortal: boolean;
    /** The companies the contact may be moved to. */
    customers: CustomerOption[];
    /** The contact's deals, newest first. */
    deals: Deal[];
    /** What points at this contact through record-link custom fields. */
    linkedRecords: LinkedRecordGroup[];
    dates: { created_at: string | null; updated_at: string | null };
};

type Detail = { label: string; value: ReactNode };

const FORM_ID = 'edit-contact-form';

type Tab = 'overview' | 'settings';

const TABS: Array<{ value: Tab; label: string; icon: LucideIcon }> = [
    { value: 'overview', label: 'Overview', icon: LayoutDashboard },
    { value: 'settings', label: 'Settings', icon: Settings },
];

async function copyText(text: string, what: string): Promise<void> {
    try {
        await navigator.clipboard.writeText(text);
        toast.success(`${what} copied.`);
    } catch {
        toast.error(`Couldn't copy the ${what.toLowerCase()}.`);
    }
}

/**
 * A small uppercase heading over one part of a tab.
 */
function SectionHeading({ title }: { title: string }) {
    return (
        <div className="flex min-h-7 items-center">
            <h3 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                {title}
            </h3>
        </div>
    );
}

/**
 * A link to call or write to the contact, with a button to copy it.
 */
function Reachable({
    href,
    value,
    what,
}: {
    href: string;
    value: string;
    what: string;
}) {
    return (
        <span className="flex min-w-0 items-center gap-1">
            <a href={href} className="truncate hover:underline">
                {value}
            </a>
            <Button
                type="button"
                variant="ghost"
                size="icon-xs"
                aria-label={`Copy the ${what.toLowerCase()}`}
                onClick={() => void copyText(value, what)}
            >
                <Copy className="size-3" />
            </Button>
        </span>
    );
}

/**
 * Whether the contact can use the company portal, when they were last there,
 * and the buttons to invite them or see the portal as they do.
 */
function ContactPortal({ opened }: { opened: OpenedContact }) {
    const { contact, can, canViewInPortal } = opened;
    const canInvite = Boolean(can.update && contact.email);
    const canView = canViewInPortal && contact.portal_access;

    return (
        <section className="space-y-2">
            <SectionHeading title="Company portal" />
            <div className="space-y-3 rounded-lg border bg-card p-3.5 text-sm">
                <p className="text-muted-foreground">
                    {contact.portal_access
                        ? contact.portal_last_seen_at
                            ? `Can sign in · last there ${timeAgo(contact.portal_last_seen_at)}`
                            : 'Can sign in · hasn’t signed in yet'
                        : 'Can’t sign in to the company portal.'}
                    {contact.portal_invited_at &&
                        ` · invited ${timeAgo(contact.portal_invited_at)}`}
                </p>
                {(canInvite || canView) && (
                    <div className="flex flex-wrap gap-2">
                        {canInvite && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    router.post(
                                        portalInvitation.url(contact.id),
                                        {},
                                        {
                                            preserveScroll: true,
                                            preserveState: true,
                                        },
                                    )
                                }
                            >
                                <Send />
                                {contact.portal_invited_at
                                    ? 'Invite again'
                                    : 'Invite to portal'}
                            </Button>
                        )}
                        {canView && (
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    router.post(viewInPortal.url(contact.id))
                                }
                            >
                                <Eye />
                                View as contact
                            </Button>
                        )}
                    </div>
                )}
            </div>
        </section>
    );
}

/**
 * Who the contact is at a glance: whose they are, how to reach them, their
 * role, their custom fields, the portal, and the records that link to them.
 */
/**
 * The deals the contact is on, each with its status and amount, opening the
 * deal's page; nothing when there are none.
 */
function ContactDeals({ deals }: { deals: Deal[] }) {
    const statuses = useDealStatuses(...deals.map((deal) => deal.status_id));

    if (deals.length === 0) {
        return null;
    }

    return (
        <section className="space-y-2">
            <SectionHeading title="Deals" />
            <ul className="divide-y rounded-lg border bg-card text-sm">
                {deals.map((deal) => {
                    const status = statuses.find(
                        (choice) => choice.id === deal.status_id,
                    );

                    return (
                        <li key={deal.id}>
                            <Link
                                href={showDeal(deal.id)}
                                className="flex min-w-0 items-center gap-3 px-3.5 py-2.5 hover:bg-accent/50"
                            >
                                <span className="min-w-0 flex-1 truncate font-medium">
                                    {deal.name}
                                </span>
                                {status && <ChoiceTag choice={status} />}
                                <span className="w-24 shrink-0 text-right text-muted-foreground tabular-nums">
                                    {dealAmount(deal, deal.amount_in_cents)}
                                </span>
                            </Link>
                        </li>
                    );
                })}
            </ul>
        </section>
    );
}

function ContactOverview({ opened }: { opened: OpenedContact }) {
    const {
        contact,
        customer,
        linkedRecords,
        dates,
        emailPreference,
        emailScore,
    } = opened;
    const customFields = useCustomFields('contact');
    const role = (usePage().props.choices?.contact_role ?? []).find(
        (option) => option.id === contact.contact_role_id,
    );

    const details: Detail[] = [
        {
            label: 'Company',
            value: (
                <Link
                    href={showCustomer(customer.id)}
                    className="truncate hover:underline"
                >
                    {customer.name}
                </Link>
            ),
        },
        { label: 'Position', value: contact.position },
        {
            label: 'Email',
            value: contact.email && (
                <Reachable
                    href={`mailto:${contact.email}`}
                    value={contact.email}
                    what="Email"
                />
            ),
        },
        {
            label: 'Marketing emails',
            value: (
                <MarketingEmails
                    preference={emailPreference}
                    hasEmail={Boolean(contact.email)}
                    canUpdate={opened.can.update === true}
                    updateUrl={updateEmailPreference.url(contact.id)}
                    linkUrl={emailPreferenceLink.url(contact.id)}
                    only={['opened', 'contacts']}
                    className="h-6 justify-start px-0 hover:bg-transparent data-[state=open]:bg-transparent"
                />
            ),
        },
        {
            label: 'Email score',
            value: <EmailScore score={emailScore} />,
        },
        { label: 'Role', value: role?.name },
        {
            label: 'Work phone',
            value: contact.work_phone && (
                <Reachable
                    href={`tel:${contact.work_phone}`}
                    value={contact.work_phone}
                    what="Phone number"
                />
            ),
        },
        {
            label: 'Mobile',
            value: contact.mobile_phone && (
                <Reachable
                    href={`tel:${contact.mobile_phone}`}
                    value={contact.mobile_phone}
                    what="Phone number"
                />
            ),
        },
        ...customFields
            .filter((field) =>
                hasCustomFieldValue(field, contact.custom_fields[field.id]),
            )
            .map((field) => ({
                label: field.name,
                value: (
                    <CustomFieldValueView
                        field={field}
                        value={contact.custom_fields[field.id]}
                    />
                ),
            })),
        { label: 'Added', value: formatDay(dates.created_at) },
        { label: 'Changed', value: formatDay(dates.updated_at) },
    ];

    return (
        <div className="space-y-5">
            {(contact.is_primary || contact.receives_invoices) && (
                <div className="flex flex-wrap gap-1.5">
                    {contact.is_primary && (
                        <SoftBadge tone="primary">Primary contact</SoftBadge>
                    )}
                    {contact.receives_invoices && (
                        <SoftBadge tone="neutral">Gets invoices</SoftBadge>
                    )}
                </div>
            )}

            <section className="space-y-2">
                <SectionHeading title="Details" />
                <dl className="grid gap-x-6 gap-y-3 rounded-lg border bg-card p-3.5 text-sm sm:grid-cols-2">
                    {details.map((detail) => (
                        <div key={detail.label} className="min-w-0">
                            <dt className="text-xs text-muted-foreground">
                                {detail.label}
                            </dt>
                            <dd className="mt-0.5 flex min-h-6 items-center truncate">
                                {detail.value || '—'}
                            </dd>
                        </div>
                    ))}
                </dl>
            </section>

            <ContactPortal opened={opened} />

            <ContactDeals deals={opened.deals} />

            <LinkedRecords groups={linkedRecords} />
        </div>
    );
}

/**
 * A contact in a sheet beside the Contacts page or their company's Contacts
 * tab, in tabs: an overview of them, and their settings, where they are
 * edited or deleted. Closing goes back to the page underneath.
 */
export default function ContactSheet({
    opened,
    onClose,
}: {
    opened: OpenedContact;
    /** Takes the contact out of the page's address once the sheet closes. */
    onClose: () => void;
}) {
    const { contact, can } = opened;
    const canManage = Boolean(can.update || can.delete);
    const tabs = TABS.filter((tab) => tab.value !== 'settings' || canManage);
    const [isOpen, setIsOpen] = useState(true);
    const [tab, setTab] = useState<Tab>('overview');
    const [isSaving, setIsSaving] = useState(false);
    const [isDeleting, setIsDeleting] = useState(false);

    const close = () => {
        setIsOpen(false);
        onClose();
    };

    return (
        <>
            <Sheet open={isOpen} onOpenChange={(open) => !open && close()}>
                <SheetContent
                    className="w-full gap-0 bg-card p-0 sm:max-w-[34rem]"
                    resizable
                    widthStorageKey="contact-sheet-width"
                    onOpenAutoFocus={(event) => {
                        event.preventDefault();
                        (event.currentTarget as HTMLElement | null)?.focus();
                    }}
                >
                    <div className="shrink-0 space-y-0.5 px-5 pt-4 pr-12">
                        <SheetTitle className="flex min-w-0 items-center gap-2 text-title leading-[1.45]">
                            <span className="flex size-6 shrink-0 items-center justify-center rounded-md bg-muted text-soft-foreground">
                                <UserRound className="size-3.5" />
                            </span>
                            <span className="truncate">
                                {contact.full_name}
                            </span>
                        </SheetTitle>
                        <SheetDescription className="truncate pl-8 text-ui text-soft-foreground">
                            {contact.position
                                ? `Contact · ${contact.position}`
                                : 'Contact'}
                        </SheetDescription>
                    </div>

                    <div
                        role="tablist"
                        aria-label="Contact"
                        className="mt-4 flex shrink-0 gap-4 overflow-x-auto px-5 text-sm shadow-[inset_0_-1px_0_var(--border)]"
                    >
                        {tabs.map(({ value, label, icon: Icon }) => (
                            <button
                                key={value}
                                type="button"
                                role="tab"
                                id={`contact-tab-${value}`}
                                aria-selected={tab === value}
                                aria-controls="contact-tab-panel"
                                onClick={() => setTab(value)}
                                className={cn(
                                    'flex shrink-0 items-center gap-1.5 border-b-2 pb-2 transition-colors outline-none focus-visible:text-foreground',
                                    tab === value
                                        ? 'border-foreground font-medium text-foreground'
                                        : 'border-transparent text-muted-foreground hover:text-foreground',
                                )}
                            >
                                <Icon className="size-3.5" />
                                {label}
                            </button>
                        ))}
                    </div>

                    <div
                        id="contact-tab-panel"
                        role="tabpanel"
                        aria-labelledby={`contact-tab-${tab}`}
                        className="min-h-0 flex-1 overflow-y-auto px-5 py-4"
                    >
                        {tab === 'overview' && (
                            <ContactOverview opened={opened} />
                        )}
                        {tab === 'settings' && (
                            <div className="space-y-8">
                                {can.update && (
                                    <Form
                                        {...UpdateContactController.form(
                                            contact.id,
                                        )}
                                        id={FORM_ID}
                                        options={{
                                            preserveScroll: true,
                                            preserveState: true,
                                        }}
                                        onStart={() => setIsSaving(true)}
                                        onFinish={() => setIsSaving(false)}
                                    >
                                        {({ errors }) => (
                                            <ContactFields
                                                contact={contact}
                                                customers={opened.customers}
                                                errors={errors}
                                            />
                                        )}
                                    </Form>
                                )}
                                {can.delete && (
                                    <section className="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-destructive/30 px-3.5 py-3">
                                        <div className="min-w-0">
                                            <h3 className="text-sm font-medium">
                                                Delete contact
                                            </h3>
                                            <p className="text-sm text-muted-foreground">
                                                Takes them off this company for
                                                good.
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            className="text-destructive hover:text-destructive"
                                            onClick={() => setIsDeleting(true)}
                                        >
                                            Delete
                                        </Button>
                                    </section>
                                )}
                            </div>
                        )}
                    </div>

                    {tab === 'settings' && can.update && (
                        <div className="flex shrink-0 items-center justify-end gap-2 border-t px-5 py-3">
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={close}
                            >
                                Close
                            </Button>
                            <SubmitButton
                                icon={Check}
                                processing={isSaving}
                                form={FORM_ID}
                                data-test="save-contact-button"
                            >
                                Save changes
                            </SubmitButton>
                        </div>
                    )}
                </SheetContent>
            </Sheet>

            {can.delete && (
                <ConfirmDelete
                    action={DeleteContactController.form(contact.id)}
                    title={`Delete ${contact.full_name}?`}
                    description="This can't be undone."
                    trigger={null}
                    open={isDeleting}
                    onOpenChange={setIsDeleting}
                />
            )}
        </>
    );
}
