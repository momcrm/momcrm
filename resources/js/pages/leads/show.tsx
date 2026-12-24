import { Head, Link, setLayoutProps } from '@inertiajs/react';
import {
    ArrowRight,
    Building2,
    CircleCheck,
    CircleX,
    Ellipsis,
    Globe,
    Handshake,
    Mail,
    Phone,
    SlidersHorizontal,
    Smartphone,
    Trash2,
    UserRound,
} from 'lucide-react';
import { useState } from 'react';
import type { InputHTMLAttributes } from 'react';
import Attachments from '@/components/attachments';
import EmailScore from '@/components/email-preferences/email-score';
import MarketingEmails from '@/components/email-preferences/marketing-emails';
import type { EmailPreference } from '@/components/email-preferences/marketing-emails';
import NotesSection from '@/components/notes/notes-section';
import TasksSection from '@/components/tasks/tasks-section';
import ConfirmDelete from '@/components/confirm-delete';
import {
    InlineCustomFieldInput,
    useCustomFields,
} from '@/components/custom-fields/custom-field-input';
import { CustomFieldValueView } from '@/components/custom-fields/custom-fields-form';
import LinkedRecords from '@/components/custom-fields/linked-records';
import ConvertLeadDialog from '@/components/leads/convert-lead-dialog';
import {
    LeadChoice,
    leadName,
    saveLead,
    useChangeLeadStatus,
    useLeadSources,
    useLeadStatuses,
} from '@/components/leads/lead-meta';
import type { LeadChanges } from '@/components/leads/lead-meta';
import {
    LostReasonProvider,
    useLostReasons,
} from '@/components/lost-reason-dialog';
import {
    OptionalChoicePicker,
    Picker,
} from '@/components/tickets/property-editors';
import {
    PanelRow,
    PanelSection,
    Plain,
    RecordAvatar,
    RecordCard,
    RecordFact,
    RecordFacts,
    RecordNotice,
    recordChipClass,
} from '@/components/record-page';
import StatusPath from '@/components/status-path';
import { AssigneeAvatar } from '@/components/tickets/ticket-meta';
import TicketConversation from '@/components/tickets/ticket-conversation';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { timeAgo } from '@/lib/format';
import { formatCents } from '@/lib/money';
import { cn } from '@/lib/utils';
import { show as showDeal } from '@/routes/deals';
import { destroy, index, show } from '@/routes/leads';
import {
    link as emailPreferenceLink,
    update as updateEmailPreference,
} from '@/routes/leads/email-preference';
import { store as storeAttachment } from '@/routes/leads/attachments';
import { store as storeNote } from '@/routes/leads/notes';
import { store as storeTask } from '@/routes/leads/tasks';
import { store as storeComment } from '@/routes/leads/comments';
import type {
    Abilities,
    ActivityItem,
    AttachmentItem,
    CustomerOption,
    Lead,
    LeadConversion,
    LinkedRecordGroup,
    Option,
    Note,
    Task,
    TicketComment,
} from '@/types';

type Props = {
    lead: Lead;
    linkedRecords: LinkedRecordGroup[];
    comments: TicketComment[];
    attachments: AttachmentItem[];
    activity: ActivityItem[];
    /** The team's members: owners, and who can be @mentioned. */
    members: CustomerOption[];
    employeeOptions: Option[];
    /** The deal it became, or what converting it would pick to start with. */
    conversion: LeadConversion;
    /** What the person behind the lead's address said about marketing emails. */
    emailPreference: EmailPreference;
    /** The points the lead's address has earned with marketing emails. */
    emailScore: number;
    customers: CustomerOption[];
    contacts: CustomerOption[];
    currencies: Option[];
    tasks: Task[];
    notes: Note[];
    taskStatuses: Option[];
    taskPriorities: Option[];
    attachmentCan: Abilities;
    dealCan: Abilities;
    customerCan: Abilities;
    contactCan: Abilities;
    can: Abilities;
};

/**
 * One lead: its status and what has happened to it, its comments and files,
 * and beside them its details, which are changed in place and save as soon
 * as they change.
 */
export default function LeadShow(props: Props) {
    return (
        <LostReasonProvider>
            <LeadPage {...props} />
        </LostReasonProvider>
    );
}

function LeadPage({
    lead,
    linkedRecords,
    comments,
    attachments,
    activity,
    members,
    employeeOptions,
    conversion,
    emailPreference,
    emailScore,
    customers,
    contacts,
    currencies,
    tasks,
    notes,
    taskStatuses,
    taskPriorities,
    attachmentCan,
    dealCan,
    customerCan,
    contactCan,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Leads', href: index() },
            { title: lead.name, href: show(lead.id) },
        ],
    });

    const [isDeleting, setIsDeleting] = useState(false);
    const [isConverting, setIsConverting] = useState(false);
    const statuses = useLeadStatuses(lead.status_id);
    const changeStatus = useChangeLeadStatus();
    const status = statuses.find((choice) => choice.id === lead.status_id);
    const lostReasons = useLostReasons(lead.lost_reason_id);
    const canUpdate = can.update === true;
    const owner = members.find((member) => member.id === lead.owner_id);
    const isLost = status?.category === 'lost';
    const canConvert =
        canUpdate && dealCan.create === true && lead.converted_at === null;

    return (
        <>
            <Head title={`${lead.name} · Leads`} />

            <div className="flex min-h-0 flex-1 flex-col lg:flex-row">
                <div className="min-w-0 flex-1 overflow-y-auto">
                    <div className="mx-auto flex w-full max-w-3xl flex-col gap-4 p-4 md:p-6">
                        <header className="overflow-hidden rounded-xl bg-card shadow-card">
                            <div className="flex items-start gap-4 p-5">
                                <RecordAvatar name={lead.name} />
                                <div className="min-w-0 flex-1 pt-0.5">
                                    <h1 className="truncate text-[22px] leading-tight font-semibold tracking-[-0.02em]">
                                        {lead.name}
                                    </h1>
                                    <LeadRole lead={lead} />
                                    <ContactLinks lead={lead} />
                                </div>
                                <div className="flex shrink-0 items-center gap-1">
                                    {canConvert && (
                                        <Button
                                            onClick={() =>
                                                setIsConverting(true)
                                            }
                                            disabled={isLost}
                                            title={
                                                isLost
                                                    ? 'A lost lead cannot be converted'
                                                    : undefined
                                            }
                                        >
                                            <Handshake />
                                            Convert to deal
                                        </Button>
                                    )}
                                    {can.delete && (
                                        <DropdownMenu>
                                            <DropdownMenuTrigger asChild>
                                                <Button
                                                    variant="ghost"
                                                    size="icon"
                                                    aria-label="More"
                                                >
                                                    <Ellipsis />
                                                </Button>
                                            </DropdownMenuTrigger>
                                            <DropdownMenuContent align="end">
                                                <DropdownMenuItem
                                                    variant="destructive"
                                                    onSelect={() =>
                                                        setIsDeleting(true)
                                                    }
                                                >
                                                    <Trash2 />
                                                    Delete lead
                                                </DropdownMenuItem>
                                            </DropdownMenuContent>
                                        </DropdownMenu>
                                    )}
                                </div>
                            </div>

                            <div className="border-t px-5 py-3.5">
                                <StatusPath
                                    statuses={statuses}
                                    value={lead.status_id}
                                    disabled={!canUpdate}
                                    onChange={(statusId) =>
                                        changeStatus(lead, statusId)
                                    }
                                />
                            </div>

                            <RecordFacts>
                                <RecordFact label="Owner">
                                    {canUpdate ? (
                                        <Picker
                                            value={lead.owner_id ?? ''}
                                            choices={[
                                                { value: '', label: 'Nobody' },
                                                ...members.map((member) => ({
                                                    value: member.id,
                                                    label: member.name,
                                                })),
                                            ]}
                                            onChange={(ownerId) =>
                                                saveLead(lead, {
                                                    owner_id: ownerId || null,
                                                })
                                            }
                                        >
                                            <Owner name={owner?.name ?? null} />
                                        </Picker>
                                    ) : (
                                        <Plain>
                                            <Owner name={owner?.name ?? null} />
                                        </Plain>
                                    )}
                                </RecordFact>
                                <RecordFact label="Source">
                                    <SourceField
                                        lead={lead}
                                        canUpdate={canUpdate}
                                    />
                                </RecordFact>
                                <RecordFact label="Added">
                                    <Plain>{timeAgo(lead.created_at)}</Plain>
                                </RecordFact>
                                <RecordFact label="Updated">
                                    <Plain>{timeAgo(lead.updated_at)}</Plain>
                                </RecordFact>
                            </RecordFacts>
                        </header>

                        {lead.converted_at !== null && (
                            <RecordNotice icon={CircleCheck} tone="success">
                                <p>
                                    <span className="font-medium text-foreground">
                                        Converted
                                    </span>{' '}
                                    {conversion.deal
                                        ? 'into a deal'
                                        : 'into a deal that has since been deleted'}{' '}
                                    {timeAgo(lead.converted_at)}.
                                </p>
                                {conversion.deal && (
                                    <Button
                                        asChild
                                        variant="outline"
                                        size="sm"
                                        className="ml-auto shrink-0"
                                    >
                                        <Link
                                            href={showDeal(conversion.deal.id)}
                                        >
                                            {conversion.deal.name}
                                            <ArrowRight />
                                        </Link>
                                    </Button>
                                )}
                            </RecordNotice>
                        )}

                        {isLost && (
                            <RecordNotice icon={CircleX} tone="destructive">
                                <div className="min-w-0">
                                    <p className="flex flex-wrap items-center gap-x-1.5">
                                        <span className="font-medium text-foreground">
                                            Lost
                                        </span>
                                        {lead.lost_reason_id && (
                                            <>
                                                <span aria-hidden>·</span>
                                                <LeadChoice
                                                    choices={lostReasons}
                                                    choiceId={
                                                        lead.lost_reason_id
                                                    }
                                                />
                                            </>
                                        )}
                                    </p>
                                    {lead.lost_notes && (
                                        <p className="mt-1 whitespace-pre-line">
                                            {lead.lost_notes}
                                        </p>
                                    )}
                                </div>
                            </RecordNotice>
                        )}

                        <LinkedRecords groups={linkedRecords} />

                        <RecordCard>
                            <TasksSection
                                tasks={tasks}
                                storeUrl={storeTask.url(lead.id)}
                                subjectName={lead.name}
                                members={members}
                                statuses={taskStatuses}
                                priorities={taskPriorities}
                                canUpdate={canUpdate}
                            />
                        </RecordCard>

                        <RecordCard>
                            <NotesSection
                                notes={notes}
                                storeUrl={storeNote.url(lead.id)}
                                members={members}
                                canUpdate={canUpdate}
                            />
                        </RecordCard>

                        <RecordCard>
                            <section className="space-y-2">
                                <h2 className="flex h-8 items-center text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                                    Files
                                </h2>
                                <Attachments
                                    attachments={attachments}
                                    uploadUrl={storeAttachment.url(lead.id)}
                                    reload={['attachments', 'activity']}
                                    can={attachmentCan}
                                />
                            </section>
                        </RecordCard>

                        <RecordCard>
                            <TicketConversation
                                storeUrl={storeComment.url(lead.id)}
                                comments={comments}
                                activity={activity}
                                members={members}
                                reload={['comments', 'activity']}
                                senderBadge="Web form"
                            />
                        </RecordCard>
                    </div>
                </div>

                <aside className="shrink-0 border-t bg-card lg:w-[22rem] lg:overflow-y-auto lg:border-t-0 lg:border-l">
                    <div className="space-y-6 p-4">
                        <PanelSection title="Person" icon={UserRound}>
                            <PanelRow label="First name">
                                <TextField
                                    lead={lead}
                                    field="first_name"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Last name">
                                <TextField
                                    lead={lead}
                                    field="last_name"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Email">
                                <TextField
                                    lead={lead}
                                    field="email"
                                    type="email"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Marketing">
                                <MarketingEmails
                                    preference={emailPreference}
                                    hasEmail={Boolean(lead.email)}
                                    canUpdate={canUpdate}
                                    updateUrl={updateEmailPreference.url(
                                        lead.id,
                                    )}
                                    linkUrl={emailPreferenceLink.url(lead.id)}
                                    only={['emailPreference']}
                                />
                            </PanelRow>
                            <PanelRow label="Email score">
                                <EmailScore
                                    score={emailScore}
                                    className="flex h-8 items-center px-2 text-sm"
                                />
                            </PanelRow>
                            <PanelRow label="Mobile">
                                <TextField
                                    lead={lead}
                                    field="mobile_phone"
                                    type="tel"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Phone">
                                <TextField
                                    lead={lead}
                                    field="phone"
                                    type="tel"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Job title">
                                <TextField
                                    lead={lead}
                                    field="job_title"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                        </PanelSection>

                        <PanelSection title="Organisation" icon={Building2}>
                            <PanelRow label="Name">
                                <TextField
                                    lead={lead}
                                    field="organization"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Website">
                                <TextField
                                    lead={lead}
                                    field="website"
                                    type="url"
                                    placeholder="https://"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Industry">
                                <TextField
                                    lead={lead}
                                    field="industry"
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                            <PanelRow label="Employees">
                                {canUpdate ? (
                                    <Picker
                                        value={lead.employees ?? ''}
                                        choices={[
                                            { value: '', label: 'Not known' },
                                            ...employeeOptions,
                                        ]}
                                        onChange={(employees) =>
                                            saveLead(lead, {
                                                employees: employees || null,
                                            })
                                        }
                                    >
                                        <EmployeesValue
                                            value={lead.employees}
                                            options={employeeOptions}
                                        />
                                    </Picker>
                                ) : (
                                    <Plain>
                                        <EmployeesValue
                                            value={lead.employees}
                                            options={employeeOptions}
                                        />
                                    </Plain>
                                )}
                            </PanelRow>
                            <PanelRow label="Annual revenue">
                                <RevenueField
                                    lead={lead}
                                    canUpdate={canUpdate}
                                />
                            </PanelRow>
                        </PanelSection>

                        <CustomFieldsSection
                            lead={lead}
                            canUpdate={canUpdate}
                        />
                    </div>
                </aside>
            </div>

            {canConvert && (
                <ConvertLeadDialog
                    open={isConverting}
                    onOpenChange={setIsConverting}
                    lead={lead}
                    conversion={conversion}
                    customers={customers}
                    contacts={contacts}
                    currencies={currencies}
                    canCreateCustomer={customerCan.create === true}
                    canCreateContact={contactCan.create === true}
                />
            )}

            {can.delete && (
                <ConfirmDelete
                    action={destroy.form(lead.id)}
                    title={`Delete ${lead.name}?`}
                    description="Its comments and files go with it. It can't be restored."
                    trigger={null}
                    open={isDeleting}
                    onOpenChange={setIsDeleting}
                />
            )}
        </>
    );
}

/**
 * What the person does and where, such as "Buyer at Acme"; the organisation
 * alone when the lead is named after it.
 */
function LeadRole({ lead }: { lead: Lead }) {
    const organization =
        lead.full_name !== '' && lead.organization ? lead.organization : null;

    if (!lead.job_title && !organization) {
        return <p className="mt-0.5 text-sm text-muted-foreground">Lead</p>;
    }

    return (
        <p className="mt-0.5 flex min-w-0 items-center gap-1.5 text-sm text-soft-foreground">
            {lead.job_title && (
                <span className="truncate">{lead.job_title}</span>
            )}
            {lead.job_title && organization && (
                <span className="text-subtle-foreground">at</span>
            )}
            {organization && (
                <span className="flex min-w-0 items-center gap-1 font-medium text-foreground">
                    <Building2 className="size-3.5 shrink-0 text-subtle-foreground" />
                    <span className="truncate">{organization}</span>
                </span>
            )}
        </p>
    );
}

/** Ways to reach the lead, each a link that starts an email, call or visit. */
function ContactLinks({ lead }: { lead: Lead }) {
    const links = [
        lead.email && {
            icon: Mail,
            label: lead.email,
            href: `mailto:${lead.email}`,
        },
        lead.mobile_phone && {
            icon: Smartphone,
            label: lead.mobile_phone,
            href: `tel:${lead.mobile_phone}`,
        },
        lead.phone && {
            icon: Phone,
            label: lead.phone,
            href: `tel:${lead.phone}`,
        },
        lead.website && {
            icon: Globe,
            label: lead.website.replace(/^https?:\/\//, '').replace(/\/$/, ''),
            href: /^https?:\/\//.test(lead.website)
                ? lead.website
                : `https://${lead.website}`,
        },
    ].filter((link) => !!link);

    if (links.length === 0) {
        return null;
    }

    return (
        <div className="mt-3 flex flex-wrap gap-1.5">
            {links.map(({ icon: Icon, label, href }) => (
                <a
                    key={href}
                    href={href}
                    target={href.startsWith('http') ? '_blank' : undefined}
                    rel={href.startsWith('http') ? 'noreferrer' : undefined}
                    className={recordChipClass}
                >
                    <Icon />
                    <span className="truncate">{label}</span>
                </a>
            ))}
        </div>
    );
}

function Owner({ name }: { name: string | null }) {
    return name ? (
        <>
            <AssigneeAvatar name={name} />
            <span className="truncate">{name}</span>
        </>
    ) : (
        <span className="text-muted-foreground">Nobody</span>
    );
}

function EmployeesValue({
    value,
    options,
}: {
    value: string | null;
    options: Option[];
}) {
    const label = options.find((option) => option.value === value)?.label;

    return label ? (
        <span className="truncate">{label}</span>
    ) : (
        <span className="text-muted-foreground">Not known</span>
    );
}

function SourceField({ lead, canUpdate }: { lead: Lead; canUpdate: boolean }) {
    const sources = useLeadSources(lead.source_id);

    return canUpdate ? (
        <OptionalChoicePicker
            value={lead.source_id}
            choices={sources}
            none="None"
            onChange={(sourceId) => saveLead(lead, { source_id: sourceId })}
        />
    ) : (
        <Plain>
            <LeadChoice choices={sources} choiceId={lead.source_id} />
        </Plain>
    );
}

/**
 * A line of text that looks like plain text until hovered, and saves when
 * it loses focus or Enter is pressed. Escape puts it back.
 */
function InlineInput({
    value,
    onSave,
    className,
    ...props
}: {
    value: string | null;
    onSave: (value: string | null) => void;
} & Omit<InputHTMLAttributes<HTMLInputElement>, 'value' | 'defaultValue'>) {
    return (
        <input
            key={value ?? ''}
            defaultValue={value ?? ''}
            onBlur={(event) => {
                const next = event.target.value.trim() || null;

                if (next !== value) {
                    onSave(next);
                }
            }}
            onKeyDown={(event) => {
                if (event.key === 'Enter') {
                    event.currentTarget.blur();
                } else if (event.key === 'Escape') {
                    event.currentTarget.value = value ?? '';
                    event.currentTarget.blur();
                }
            }}
            className={cn(
                'h-8 w-full min-w-0 rounded-md border border-transparent bg-transparent px-2 hover:bg-accent/60 focus:border-ring focus:bg-background focus:outline-none',
                className,
            )}
            {...props}
        />
    );
}

type TextFieldName = keyof Pick<
    LeadChanges,
    | 'first_name'
    | 'last_name'
    | 'email'
    | 'mobile_phone'
    | 'phone'
    | 'job_title'
    | 'organization'
    | 'website'
    | 'industry'
>;

function TextField({
    lead,
    field,
    type = 'text',
    placeholder = 'Empty',
    canUpdate,
}: {
    lead: Lead;
    field: TextFieldName;
    type?: 'text' | 'email' | 'tel' | 'url';
    placeholder?: string;
    canUpdate: boolean;
}) {
    if (!canUpdate) {
        return <Plain>{lead[field]}</Plain>;
    }

    return (
        <InlineInput
            value={lead[field]}
            type={type}
            placeholder={placeholder}
            maxLength={field === 'mobile_phone' || field === 'phone' ? 50 : 255}
            aria-label={field.replace('_', ' ')}
            className="placeholder:text-subtle-foreground"
            onSave={(value) => {
                const next = { ...lead, [field]: value };

                saveLead(
                    lead,
                    { [field]: value },
                    {
                        full_name: [next.first_name, next.last_name]
                            .filter(Boolean)
                            .join(' '),
                        name: leadName(next.first_name, next.last_name, next),
                    },
                );
            }}
        />
    );
}

function RevenueField({ lead, canUpdate }: { lead: Lead; canUpdate: boolean }) {
    const dollars =
        lead.annual_revenue_in_cents === null
            ? null
            : String(lead.annual_revenue_in_cents / 100);

    if (!canUpdate) {
        return <Plain>{formatCents(lead.annual_revenue_in_cents)}</Plain>;
    }

    return (
        <InlineInput
            value={dollars}
            type="number"
            inputMode="decimal"
            min={0}
            step="0.01"
            placeholder="Empty"
            aria-label="Annual revenue"
            className="tabular-nums placeholder:text-subtle-foreground"
            onSave={(value) =>
                saveLead(lead, {
                    annual_revenue_in_cents:
                        value === null ? null : Math.round(Number(value) * 100),
                })
            }
        />
    );
}

function CustomFieldsSection({
    lead,
    canUpdate,
}: {
    lead: Lead;
    canUpdate: boolean;
}) {
    const fields = useCustomFields('lead');

    if (fields.length === 0) {
        return null;
    }

    return (
        <PanelSection title="More" icon={SlidersHorizontal}>
            {fields.map((field) => (
                <PanelRow key={field.id} label={field.name}>
                    {canUpdate ? (
                        <InlineCustomFieldInput
                            field={field}
                            value={lead.custom_fields[field.id]}
                            onChange={(value) =>
                                saveLead(lead, {
                                    custom_fields: { [field.id]: value },
                                })
                            }
                        />
                    ) : (
                        <Plain>
                            <CustomFieldValueView
                                field={field}
                                value={lead.custom_fields[field.id]}
                            />
                        </Plain>
                    )}
                </PanelRow>
            ))}
        </PanelSection>
    );
}
