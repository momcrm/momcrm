import { Head, Link, setLayoutProps } from '@inertiajs/react';
import { Ellipsis, Trash2 } from 'lucide-react';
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
import {
    DealChoice,
    dealAmount,
    saveDeal,
    useChangeDealStatus,
    useDealSources,
    useDealStatuses,
} from '@/components/deals/deal-meta';
import {
    LostReasonProvider,
    useLostReasons,
} from '@/components/lost-reason-dialog';
import {
    DateField,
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
import { formatDay } from '@/lib/dates';
import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';
import { show as showCustomer } from '@/routes/customers';
import { destroy, index, show } from '@/routes/deals';
import { show as showLead } from '@/routes/leads';
import { store as storeAttachment } from '@/routes/deals/attachments';
import { store as storeNote } from '@/routes/deals/notes';
import { store as storeTask } from '@/routes/deals/tasks';
import { store as storeComment } from '@/routes/deals/comments';
import type {
    Abilities,
    ActivityItem,
    AttachmentItem,
    CustomerOption,
    Deal,
    LinkedRecordGroup,
    Option,
    Note,
    Task,
    TicketComment,
} from '@/types';

type Props = {
    deal: Deal;
    /** The lead the deal was converted from, if it was and still exists. */
    lead: { id: string; name: string } | null;
    linkedRecords: LinkedRecordGroup[];
    comments: TicketComment[];
    attachments: AttachmentItem[];
    activity: ActivityItem[];
    /** The team's members: owners, and who can be @mentioned. */
    members: CustomerOption[];
    customers: CustomerOption[];
    contacts: CustomerOption[];
    currencies: Option[];
    tasks: Task[];
    notes: Note[];
    taskStatuses: Option[];
    taskPriorities: Option[];
    attachmentCan: Abilities;
    can: Abilities;
};

/** A name as its picker shows it, without the company after a contact. */
function optionName(options: CustomerOption[], id: string | null) {
    return options.find((option) => option.id === id)?.name ?? null;
}

/**
 * One deal: its stage, what it is worth and what has happened to it, its
 * comments and files, and beside them its details, which are changed in
 * place and save as soon as they change.
 */
export default function DealShow(props: Props) {
    return (
        <LostReasonProvider>
            <DealPage {...props} />
        </LostReasonProvider>
    );
}

function DealPage({
    deal,
    lead,
    linkedRecords,
    comments,
    attachments,
    activity,
    members,
    customers,
    contacts,
    currencies,
    tasks,
    notes,
    taskStatuses,
    taskPriorities,
    attachmentCan,
    can,
}: Props) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Deals', href: index() },
            { title: deal.name, href: show(deal.id) },
        ],
    });

    const [isDeleting, setIsDeleting] = useState(false);
    const statuses = useDealStatuses(deal.status_id);
    const changeStatus = useChangeDealStatus();
    const status = statuses.find((choice) => choice.id === deal.status_id);
    const lostReasons = useLostReasons(deal.lost_reason_id);
    const canUpdate = can.update === true;
    const owner = members.find((member) => member.id === deal.owner_id);

    return (
        <>
            <Head title={`${deal.name} · Deals`} />

            <div className="flex min-h-0 flex-1 flex-col lg:flex-row">
                <div className="min-w-0 flex-1 overflow-y-auto">
                    <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 p-4 md:p-6">
                        <header className="flex items-start gap-3">
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-xs text-muted-foreground">
                                    Deal
                                    {deal.customer_id && deal.customer_name && (
                                        <>
                                            {' · '}
                                            <Link
                                                href={showCustomer(
                                                    deal.customer_id,
                                                )}
                                                className="hover:text-foreground hover:underline"
                                            >
                                                {deal.customer_name}
                                            </Link>
                                        </>
                                    )}
                                    {deal.contact_name &&
                                        ` · ${deal.contact_name}`}
                                </p>
                                <h1 className="truncate text-xl font-semibold tracking-tight">
                                    {deal.name}
                                </h1>
                            </div>
                            {canUpdate ? (
                                <div className="w-44 shrink-0 rounded-md border">
                                    <Picker
                                        value={deal.status_id ?? ''}
                                        choices={statuses.map((choice) => ({
                                            value: choice.id,
                                            label: choice.name,
                                            hue: choice.hue,
                                        }))}
                                        onChange={(statusId) =>
                                            changeStatus(deal, statusId)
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
                                            Delete deal
                                        </DropdownMenuItem>
                                    </DropdownMenuContent>
                                </DropdownMenu>
                            )}
                        </header>

                        <dl className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                            <Figure label="Amount">
                                {dealAmount(deal, deal.amount_in_cents) || '—'}
                            </Figure>
                            <Figure label="Probability">
                                {deal.probability === null
                                    ? '—'
                                    : `${deal.probability}%`}
                            </Figure>
                            <Figure label="Weighted">
                                {dealAmount(
                                    deal,
                                    deal.weighted_amount_in_cents,
                                ) || '—'}
                            </Figure>
                            <Figure
                                label={
                                    deal.closed_on ? 'Closed' : 'Expected close'
                                }
                            >
                                {deal.closed_on
                                    ? formatDay(deal.closed_on)
                                    : deal.expected_close_on
                                      ? formatDay(deal.expected_close_on)
                                      : '—'}
                            </Figure>
                        </dl>

                        {status?.category === 'lost' && (
                            <section className="rounded-lg border border-destructive/30 bg-destructive/5 p-3 text-sm">
                                <p className="font-medium">
                                    Lost
                                    {deal.lost_reason_id && (
                                        <>
                                            {': '}
                                            <DealChoice
                                                choices={lostReasons}
                                                choiceId={deal.lost_reason_id}
                                            />
                                        </>
                                    )}
                                </p>
                                {deal.lost_notes && (
                                    <p className="mt-1 whitespace-pre-line text-muted-foreground">
                                        {deal.lost_notes}
                                    </p>
                                )}
                            </section>
                        )}

                        <LinkedRecords groups={linkedRecords} />

                        <TasksSection
                            tasks={tasks}
                            storeUrl={storeTask.url(deal.id)}
                            subjectName={deal.name}
                            members={members}
                            statuses={taskStatuses}
                            priorities={taskPriorities}
                            canUpdate={canUpdate}
                        />

                        <NotesSection
                            notes={notes}
                            storeUrl={storeNote.url(deal.id)}
                            members={members}
                            canUpdate={canUpdate}
                        />

                        <section className="space-y-2">
                            <h2 className="text-xs font-medium tracking-wide text-subtle-foreground uppercase">
                                Files
                            </h2>
                            <Attachments
                                attachments={attachments}
                                uploadUrl={storeAttachment.url(deal.id)}
                                reload={['attachments', 'activity']}
                                can={attachmentCan}
                            />
                        </section>

                        <TicketConversation
                            storeUrl={storeComment.url(deal.id)}
                            comments={comments}
                            activity={activity}
                            members={members}
                            reload={['comments', 'activity']}
                        />
                    </div>
                </div>

                <aside className="shrink-0 border-t bg-card lg:w-80 lg:overflow-y-auto lg:border-t-0 lg:border-l">
                    <div className="space-y-6 p-4">
                        <PanelSection title="Deal">
                            <Row label="Name">
                                {canUpdate ? (
                                    <InlineInput
                                        value={deal.name}
                                        maxLength={255}
                                        aria-label="Name"
                                        onSave={(name) =>
                                            name &&
                                            saveDeal(deal, { name }, { name })
                                        }
                                    />
                                ) : (
                                    <Plain>{deal.name}</Plain>
                                )}
                            </Row>
                            <Row label="Amount">
                                <AmountField
                                    deal={deal}
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Currency">
                                {canUpdate ? (
                                    <Picker
                                        value={deal.currency ?? ''}
                                        choices={currencies}
                                        onChange={(currency) =>
                                            saveDeal(deal, { currency })
                                        }
                                    >
                                        <span>{deal.currency}</span>
                                    </Picker>
                                ) : (
                                    <Plain>{deal.currency}</Plain>
                                )}
                            </Row>
                            <Row label="Probability">
                                <ProbabilityField
                                    deal={deal}
                                    canUpdate={canUpdate}
                                />
                            </Row>
                            <Row label="Expected close">
                                {canUpdate ? (
                                    <DateField
                                        key={deal.expected_close_on ?? ''}
                                        label="Expected close"
                                        value={deal.expected_close_on}
                                        onChange={(day) =>
                                            saveDeal(deal, {
                                                expected_close_on: day,
                                            })
                                        }
                                    />
                                ) : (
                                    <Plain>
                                        {deal.expected_close_on &&
                                            formatDay(deal.expected_close_on)}
                                    </Plain>
                                )}
                            </Row>
                            {deal.closed_on && (
                                <Row label="Closed">
                                    <Plain>{formatDay(deal.closed_on)}</Plain>
                                </Row>
                            )}
                        </PanelSection>

                        <PanelSection title="With">
                            <Row label="Company">
                                {canUpdate ? (
                                    <Picker
                                        value={deal.customer_id ?? ''}
                                        choices={[
                                            { value: '', label: 'No company' },
                                            ...customers.map((customer) => ({
                                                value: customer.id,
                                                label: customer.name,
                                            })),
                                        ]}
                                        onChange={(customerId) =>
                                            saveDeal(
                                                deal,
                                                {
                                                    customer_id:
                                                        customerId || null,
                                                },
                                                {
                                                    customer_name: optionName(
                                                        customers,
                                                        customerId,
                                                    ),
                                                },
                                            )
                                        }
                                    >
                                        <Named
                                            name={deal.customer_name}
                                            none="No company"
                                        />
                                    </Picker>
                                ) : (
                                    <Plain>
                                        <Named
                                            name={deal.customer_name}
                                            none="No company"
                                        />
                                    </Plain>
                                )}
                            </Row>
                            <Row label="Contact">
                                {canUpdate ? (
                                    <Picker
                                        value={deal.contact_id ?? ''}
                                        choices={[
                                            { value: '', label: 'No contact' },
                                            ...contacts.map((contact) => ({
                                                value: contact.id,
                                                label: contact.name,
                                            })),
                                        ]}
                                        onChange={(contactId) =>
                                            saveDeal(
                                                deal,
                                                {
                                                    contact_id:
                                                        contactId || null,
                                                },
                                                {
                                                    contact_name:
                                                        optionName(
                                                            contacts,
                                                            contactId,
                                                        )?.split(' · ')[0] ??
                                                        null,
                                                },
                                            )
                                        }
                                    >
                                        <Named
                                            name={deal.contact_name}
                                            none="No contact"
                                        />
                                    </Picker>
                                ) : (
                                    <Plain>
                                        <Named
                                            name={deal.contact_name}
                                            none="No contact"
                                        />
                                    </Plain>
                                )}
                            </Row>
                            <Row label="Owner">
                                {canUpdate ? (
                                    <Picker
                                        value={deal.owner_id ?? ''}
                                        choices={[
                                            { value: '', label: 'Nobody' },
                                            ...members.map((member) => ({
                                                value: member.id,
                                                label: member.name,
                                            })),
                                        ]}
                                        onChange={(ownerId) =>
                                            saveDeal(deal, {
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
                                    deal={deal}
                                    canUpdate={canUpdate}
                                />
                            </Row>
                        </PanelSection>

                        <CustomFieldsSection
                            deal={deal}
                            canUpdate={canUpdate}
                        />

                        <PanelSection title="History">
                            {lead && (
                                <Row label="From lead">
                                    <Plain>
                                        <Link
                                            href={showLead(lead.id)}
                                            className="truncate underline-offset-2 hover:underline"
                                        >
                                            {lead.name}
                                        </Link>
                                    </Plain>
                                </Row>
                            )}
                            <Row label="Added">
                                <Plain>{timeAgo(deal.created_at)}</Plain>
                            </Row>
                            <Row label="Updated">
                                <Plain>{timeAgo(deal.updated_at)}</Plain>
                            </Row>
                        </PanelSection>
                    </div>
                </aside>
            </div>

            {can.delete && (
                <ConfirmDelete
                    action={destroy.form(deal.id)}
                    title={`Delete ${deal.name}?`}
                    description="Its comments and files go with it. It can't be restored."
                    trigger={null}
                    open={isDeleting}
                    onOpenChange={setIsDeleting}
                />
            )}
        </>
    );
}

function Figure({ label, children }: { label: string; children: ReactNode }) {
    return (
        <div className="rounded-lg border px-3 py-2.5">
            <dt className="text-xs text-muted-foreground">{label}</dt>
            <dd className="mt-0.5 truncate text-base font-semibold tabular-nums">
                {children}
            </dd>
        </div>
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

function Named({ name, none }: { name: string | null; none: string }) {
    return name ? (
        <span className="truncate">{name}</span>
    ) : (
        <span className="text-muted-foreground">{none}</span>
    );
}

function SourceField({ deal, canUpdate }: { deal: Deal; canUpdate: boolean }) {
    const sources = useDealSources(deal.source_id);

    return canUpdate ? (
        <OptionalChoicePicker
            value={deal.source_id}
            choices={sources}
            none="None"
            onChange={(sourceId) => saveDeal(deal, { source_id: sourceId })}
        />
    ) : (
        <Plain>
            <DealChoice choices={sources} choiceId={deal.source_id} />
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

function AmountField({ deal, canUpdate }: { deal: Deal; canUpdate: boolean }) {
    if (!canUpdate) {
        return <Plain>{dealAmount(deal, deal.amount_in_cents)}</Plain>;
    }

    return (
        <InlineInput
            value={
                deal.amount_in_cents === null
                    ? null
                    : String(deal.amount_in_cents / 100)
            }
            type="number"
            inputMode="decimal"
            min={0}
            step="0.01"
            placeholder="Empty"
            aria-label="Amount"
            className="tabular-nums placeholder:text-subtle-foreground"
            onSave={(value) =>
                saveDeal(deal, {
                    amount_in_cents:
                        value === null ? null : Math.round(Number(value) * 100),
                })
            }
        />
    );
}

function ProbabilityField({
    deal,
    canUpdate,
}: {
    deal: Deal;
    canUpdate: boolean;
}) {
    if (!canUpdate) {
        return (
            <Plain>
                {deal.probability === null ? null : `${deal.probability}%`}
            </Plain>
        );
    }

    return (
        <InlineInput
            value={deal.probability === null ? null : String(deal.probability)}
            type="number"
            inputMode="numeric"
            min={0}
            max={100}
            placeholder="0–100"
            aria-label="Probability"
            className="tabular-nums placeholder:text-subtle-foreground"
            onSave={(value) =>
                saveDeal(deal, {
                    probability:
                        value === null
                            ? null
                            : Math.min(100, Math.max(0, Math.round(+value))),
                })
            }
        />
    );
}

function CustomFieldsSection({
    deal,
    canUpdate,
}: {
    deal: Deal;
    canUpdate: boolean;
}) {
    const fields = useCustomFields('deal');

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
                            value={deal.custom_fields[field.id]}
                            onChange={(value) =>
                                saveDeal(deal, {
                                    custom_fields: { [field.id]: value },
                                })
                            }
                        />
                    ) : (
                        <Plain>
                            <CustomFieldValueView
                                field={field}
                                value={deal.custom_fields[field.id]}
                            />
                        </Plain>
                    )}
                </Row>
            ))}
        </PanelSection>
    );
}
