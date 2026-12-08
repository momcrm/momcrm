import { Form } from '@inertiajs/react';
import { Handshake } from 'lucide-react';
import { useState } from 'react';
import type { ReactNode } from 'react';
import ConvertLeadController from '@/actions/App/Lead/Controllers/ConvertLeadController';
import { useDealStatuses } from '@/components/deals/deal-meta';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { ToggleGroup, ToggleGroupItem } from '@/components/ui/toggle-group';
import type { CustomerOption, Lead, LeadConversion, Option } from '@/types';

type Source = 'new' | 'existing' | 'none';

/** A company's own name, without the short prefix its picker shows. */
function companyName(option: CustomerOption | undefined): string {
    return option?.name.split(' · ').at(-1) ?? '';
}

/**
 * Converts a lead into a deal. The company and the contact are each made
 * from the lead, picked from the team's, or left out; one the team has
 * already with the lead's organisation name or email address is picked to
 * start with. The deal is named after its company unless named here, and
 * starts in the team's default open status. Converting opens the deal.
 */
export default function ConvertLeadDialog({
    open,
    onOpenChange,
    lead,
    conversion,
    customers,
    contacts,
    currencies,
    canCreateCustomer,
    canCreateContact,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    lead: Lead;
    conversion: LeadConversion;
    customers: CustomerOption[];
    contacts: CustomerOption[];
    currencies: Option[];
    canCreateCustomer: boolean;
    canCreateContact: boolean;
}) {
    const statuses = useDealStatuses().filter(
        (status) => !status.is_archived && status.category !== 'lost',
    );
    const defaultStatus =
        statuses.find(
            (status) => status.is_default && status.category === 'open',
        ) ?? statuses[0];
    const startingCompany: Source = conversion.customer
        ? 'existing'
        : lead.organization && canCreateCustomer
          ? 'new'
          : 'none';
    const [company, setCompany] = useState<Source>(startingCompany);
    const [contact, setContact] = useState<Source>(
        startingContact(startingCompany),
    );
    const [customerId, setCustomerId] = useState(conversion.customer?.id ?? '');
    const [customerName, setCustomerName] = useState(
        lead.organization ?? lead.name,
    );
    const [openCount, setOpenCount] = useState(0);
    const [wasOpen, setWasOpen] = useState(false);

    function startingContact(forCompany: Source): Source {
        if (conversion.contact) {
            return 'existing';
        }

        return canMakeContact(forCompany) ? 'new' : 'none';
    }

    function canMakeContact(forCompany: Source): boolean {
        return (
            canCreateContact &&
            forCompany !== 'none' &&
            lead.first_name !== null
        );
    }

    // Starts afresh each time it opens.
    if (open !== wasOpen) {
        setWasOpen(open);

        if (open) {
            setOpenCount((count) => count + 1);
            setCompany(startingCompany);
            setContact(startingContact(startingCompany));
            setCustomerId(conversion.customer?.id ?? '');
            setCustomerName(lead.organization ?? lead.name);
        }
    }

    const dealName =
        company === 'existing'
            ? companyName(
                  customers.find((customer) => customer.id === customerId),
              ) || lead.name
            : company === 'new'
              ? customerName || lead.name
              : lead.name;

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] sm:max-w-xl">
                <DialogTitle>Convert to deal</DialogTitle>
                <DialogDescription>
                    Turn {lead.name} into a deal. Its comments, files and
                    activity stay on the lead, and the deal links back to it.
                </DialogDescription>
                <Form
                    key={openCount}
                    {...ConvertLeadController.form(lead.id)}
                    transform={(data) => {
                        const { amount, ...rest } = data;

                        return {
                            ...rest,
                            amount_in_cents:
                                typeof amount === 'string' && amount !== ''
                                    ? Math.round(Number(amount) * 100)
                                    : null,
                        };
                    }}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <DialogBody className="space-y-6">
                                {errors.lead && (
                                    <InputError message={errors.lead} />
                                )}

                                <Section
                                    title="Company"
                                    value={company}
                                    onChange={(next) => {
                                        setCompany(next);

                                        if (
                                            contact === 'new' &&
                                            !canMakeContact(next)
                                        ) {
                                            setContact('none');
                                        }
                                    }}
                                    canCreate={canCreateCustomer}
                                    name="company"
                                >
                                    {company === 'new' && (
                                        <FormField
                                            id="convert-customer_name"
                                            label="Name"
                                            error={errors.customer_name}
                                        >
                                            <Input
                                                id="convert-customer_name"
                                                name="customer_name"
                                                value={customerName}
                                                onChange={(event) =>
                                                    setCustomerName(
                                                        event.target.value,
                                                    )
                                                }
                                            />
                                        </FormField>
                                    )}
                                    {company === 'existing' && (
                                        <FormField
                                            id="convert-customer_id"
                                            label="Company"
                                            error={errors.customer_id}
                                        >
                                            <NativeSelect
                                                id="convert-customer_id"
                                                name="customer_id"
                                                value={customerId}
                                                onChange={(event) =>
                                                    setCustomerId(
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="" disabled>
                                                    Choose a company
                                                </option>
                                                {customers.map((customer) => (
                                                    <option
                                                        key={customer.id}
                                                        value={customer.id}
                                                    >
                                                        {customer.name}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </FormField>
                                    )}
                                    <Hint>
                                        {company === 'new'
                                            ? lead.website
                                                ? `Made with the lead's website, ${lead.website}.`
                                                : 'Made from the lead.'
                                            : company === 'existing'
                                              ? conversion.customer &&
                                                customerId ===
                                                    conversion.customer.id
                                                  ? `Found by its name, ${conversion.customer.name}.`
                                                  : null
                                              : 'The deal won’t be with a company.'}
                                    </Hint>
                                </Section>

                                <Section
                                    title="Contact"
                                    value={contact}
                                    onChange={setContact}
                                    canCreate={canMakeContact(company)}
                                    name="contact"
                                >
                                    {contact === 'existing' && (
                                        <FormField
                                            id="convert-contact_id"
                                            label="Contact"
                                            error={errors.contact_id}
                                        >
                                            <NativeSelect
                                                id="convert-contact_id"
                                                name="contact_id"
                                                defaultValue={
                                                    conversion.contact?.id ?? ''
                                                }
                                            >
                                                <option value="" disabled>
                                                    Choose a contact
                                                </option>
                                                {contacts.map((option) => (
                                                    <option
                                                        key={option.id}
                                                        value={option.id}
                                                    >
                                                        {option.name}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </FormField>
                                    )}
                                    <Hint>
                                        {contact === 'new'
                                            ? [
                                                  lead.full_name,
                                                  lead.email,
                                                  lead.job_title,
                                              ]
                                                  .filter(Boolean)
                                                  .join(' · ')
                                            : contact === 'existing'
                                              ? conversion.contact
                                                  ? `${conversion.contact.name} has the lead's email address.`
                                                  : null
                                              : lead.first_name === null
                                                ? 'The lead has no person’s name to make a contact from.'
                                                : company === 'none'
                                                  ? 'A new contact needs a company.'
                                                  : 'The deal won’t have a contact.'}
                                    </Hint>
                                    {errors.contact && (
                                        <InputError message={errors.contact} />
                                    )}
                                </Section>

                                <section className="space-y-3">
                                    <h3 className="text-sm font-medium">
                                        Deal
                                    </h3>
                                    <div className="grid gap-5 sm:grid-cols-2">
                                        <div className="sm:col-span-2">
                                            <FormField
                                                id="convert-name"
                                                label="Name"
                                                error={errors.name}
                                            >
                                                <Input
                                                    id="convert-name"
                                                    name="name"
                                                    placeholder={dealName}
                                                />
                                            </FormField>
                                        </div>
                                        <FormField
                                            id="convert-amount"
                                            label="Amount"
                                            error={errors.amount_in_cents}
                                        >
                                            <Input
                                                id="convert-amount"
                                                name="amount"
                                                type="number"
                                                inputMode="decimal"
                                                min={0}
                                                step="0.01"
                                            />
                                        </FormField>
                                        <FormField
                                            id="convert-currency"
                                            label="Currency"
                                            error={errors.currency}
                                        >
                                            <NativeSelect
                                                id="convert-currency"
                                                name="currency"
                                                defaultValue=""
                                            >
                                                <option value="">
                                                    The company's
                                                </option>
                                                {currencies.map((currency) => (
                                                    <option
                                                        key={currency.value}
                                                        value={currency.value}
                                                    >
                                                        {currency.label}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </FormField>
                                        <FormField
                                            id="convert-expected_close_on"
                                            label="Expected close"
                                            error={errors.expected_close_on}
                                        >
                                            <Input
                                                id="convert-expected_close_on"
                                                name="expected_close_on"
                                                type="date"
                                            />
                                        </FormField>
                                        <FormField
                                            id="convert-status_id"
                                            label="Status"
                                            error={errors.status_id}
                                        >
                                            <NativeSelect
                                                id="convert-status_id"
                                                name="status_id"
                                                defaultValue={
                                                    defaultStatus?.id ?? ''
                                                }
                                            >
                                                {statuses.map((status) => (
                                                    <option
                                                        key={status.id}
                                                        value={status.id}
                                                    >
                                                        {status.name}
                                                        {status.probability !=
                                                            null &&
                                                            ` (${status.probability}%)`}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </FormField>
                                    </div>
                                    <Hint>
                                        The deal gets the lead’s owner, source
                                        and the custom fields both have.
                                    </Hint>
                                </section>
                            </DialogBody>

                            <DialogFooter>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    onClick={() => onOpenChange(false)}
                                >
                                    Cancel
                                </Button>
                                <SubmitButton
                                    icon={Handshake}
                                    processing={processing}
                                    data-test="convert-lead-button"
                                >
                                    Convert
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}

/**
 * Where the company or contact comes from: made from the lead, one the team
 * has, or none. "New" is offered only when one can be made.
 */
function Section({
    title,
    value,
    onChange,
    canCreate,
    name,
    children,
}: {
    title: string;
    value: Source;
    onChange: (value: Source) => void;
    canCreate: boolean;
    name: string;
    children: ReactNode;
}) {
    return (
        <section className="space-y-3">
            <div className="flex items-center justify-between gap-3">
                <h3 className="text-sm font-medium">{title}</h3>
                <input type="hidden" name={name} value={value} />
                <ToggleGroup
                    type="single"
                    variant="segmented"
                    value={value}
                    onValueChange={(next) => next && onChange(next as Source)}
                    aria-label={`Where the ${title.toLowerCase()} comes from`}
                >
                    <ToggleGroupItem value="new" disabled={!canCreate}>
                        New
                    </ToggleGroupItem>
                    <ToggleGroupItem value="existing">Existing</ToggleGroupItem>
                    <ToggleGroupItem value="none">None</ToggleGroupItem>
                </ToggleGroup>
            </div>
            {children}
        </section>
    );
}

function Hint({ children }: { children: ReactNode }) {
    return children ? (
        <p className="text-xs text-muted-foreground">{children}</p>
    ) : null;
}
