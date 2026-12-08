import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Ellipsis, Handshake, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { InputHTMLAttributes, ReactNode } from 'react';
import Attachments from '@/components/attachments';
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
import { AssigneeAvatar, ChoiceTag } from '@/components/tickets/ticket-meta';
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
                    <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                        <header className="flex items-start gap-3">
                            <div className="min-w-0 flex-1">
                                <p className="text-xs text-muted-foreground">
                                    Lead
                                    {lead.full_name !== '' &&
                                        lead.organization &&
                                        ` · ${lead.organization}`}
                                </p>
                                <h1 className="truncate text-xl font-semibold tracking-tight">
                                    {lead.name}
                                </h1>
                            </div>
                            {canUpdate ? (
                                <div className="w-44 shrink-0 rounded-md border">
                                    <Picker
                                        value={lead.status_id ?? ''}
                                        choices={statuses.map((choice) => ({
                                            value: choice.id,
                                            label: choice.name,
                                            hue: choice.hue,
                                        }))}
                                        onChange={(statusId) =>
                                            changeStatus(lead, statusId)
                                        }
                                    >
                                        {status ? (
                                            <ChoiceTag choice={status} />
                                        ) : (
                                            <span className="text-muted-foreground">
                                                No status
                                            </span>
                                        )}
                                    </Picker>
                                </div>
                            ) : (
                                status && <ChoiceTag choice={status} />
                            )}
                            {canConvert && (
                                <Button
                                    onClick={() => setIsConverting(true)}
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
                                            onSelect={() => setIsDeleting(true)}
                                        >
                                            <Trash2 />
                                            Delete lead
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            )}
                        </header>

                        {lead.converted_at !== null && (
                            <section className="rounded-lg border border-primary/30 bg-primary/5 p-3 text-sm">
                                <p>
                                    <span className="font-medium">
                                        Converted
                                    </span>{' '}
                                    {conversion.deal ? (
                                        <>
                                            into the deal{' '}
                                            <Link
                                                href={showDeal(
                                                    conversion.deal.id,
                                                )}
                                                className="font-medium underline underline-offset-2"
                                            >
                                                {conversion.deal.name}
                                            </Link>
                                        </>
                                    ) : (
                                        'into a deal that has since been deleted'
                                    )}{' '}
                                    {timeAgo(lead.converted_at)}.
                                </p>
                            </section>
                        )}

                        {isLost && (
                            <section className="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm">
                                <p className="font-medium">
                                    Lost
                                    {lead.lost_reason_id && (
                                        <>
                                            {': '}
                                            <LeadChoice
                                                choices={lostReasons}
                                                choiceId={lead.lost_reason_id}
                                            />
                                        </>
                                    )}
                                </p>
                                {lead.lost_notes && (
                                    <p className="mt-1 whitespace-pre-line text-muted-foreground">
                                        {lead.lost_notes}
                                    </p>
                                )}
                            </section>
                        )}

                        <LinkedRecords groups={linkedRecords} />

                        <TasksSection
                            tasks={tasks}
                            storeUrl={storeTask.url(lead.id)}
                            subjectName={lead.name}
                            members={members}
                            statuses={taskStatuses}
                            priorities={taskPriorities}
                            canUpdate={canUpdate}
                        />

                        <NotesSection
                            notes={notes}
                            storeUrl={storeNote.url(lead.id)}
                            members={members}
                            canUpdate={canUpdate}
                        />

                        <section className="space-y-2">
                            <h2 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                                Files
                            </h2>
                            <Attachments
                                attachments={attachments}
                                uploadUrl={storeAttachment.url(lead.id)}
                                reload={['attachments', 'activity']}
                                can={attachmentCan}
                            />
                        </section>

                        <TicketConversation
                            storeUrl={storeComment.url(lead.id)}
                            comments={comments}
                            activity={activity}
                            members={members}
                            reload={['comments', 'activity']}
                            senderBadge="Web form"
                        />
                    </div>
                </div>

                <aside className="shrink-0 border-t bg-card lg:w-80 lg:overflow-y-auto lg:border-t-0 lg:border-l">
                    <div className="space-y-6 p-4">
                        <PanelSection title="Owner">
                            <Row label="Owner">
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
                            </Row>
                            <Row label="Source">
                                <SourceField
                                    lead={lead}
                                    canUpdate={canUpdate}
                                />
                            </Row>
                        </PanelSection>

                        <PanelSection title="Person">
                            <Row label="First name">
                                <TextField
                                    lead={lead}
                                    field="first_name"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Last name">
                                <TextField
                                    lead={lead}
                                    field="last_name"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Email">
                                <TextField
                                    lead={lead}
                                    field="email"
                                    type="email"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Mobile">
                                <TextField
                                    lead={lead}
                                    field="mobile_phone"
                                    type="tel"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Phone">
                                <TextField
                                    lead={lead}
                                    field="phone"
                                    type="tel"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Job title">
                                <TextField
                                    lead={lead}
                                    field="job_title"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                        </PanelSection>

                        <PanelSection title="Organisation">
                            <Row label="Name">
                                <TextField
                                    lead={lead}
                                    field="organization"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Website">
                                <TextField
                                    lead={lead}
                                    field="website"
                                    type="url"
                                    placeholder="https://"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Industry">
                                <TextField
                                    lead={lead}
                                    field="industry"
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Employees">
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
                            </Row>
                            <Row label="Annual revenue">
                                <RevenueField
                                    lead={lead}
                                    canUpdate={canUpdate}
                                />
                            </Row>
                        </PanelSection>

                        <CustomFieldsSection
                            lead={lead}
                            canUpdate={canUpdate}
                        />

                        <PanelSection title="History">
                            <Row label="Added">
                                <Plain>{timeAgo(lead.created_at)}</Plain>
                            </Row>
                            <Row label="Updated">
                                <Plain>{timeAgo(lead.updated_at)}</Plain>
                            </Row>
                        </PanelSection>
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

function PanelSection({
    title,
    children,
}: {
    title: string;
    children: ReactNode;
}) {
    return (
        <section className="space-y-1">
            <h2 className="px-2 text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                {title}
            </h2>
            <dl className="grid grid-cols-[6.5rem_minmax(0,1fr)] items-center gap-x-2 text-sm">
                {children}
            </dl>
        </section>
    );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
    return (
        <>
            <dt className="truncate px-2 text-muted-foreground">{label}</dt>
            <dd className="min-w-0">{children}</dd>
        </>
    );
}

function Plain({ children }: { children: ReactNode }) {
    return (
        <span className="flex h-8 min-w-0 items-center gap-2 truncate px-2">
            {children}
        </span>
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
        <PanelSection title="More">
            {fields.map((field) => (
                <Row key={field.id} label={field.name}>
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
                </Row>
            ))}
        </PanelSection>
    );
}
