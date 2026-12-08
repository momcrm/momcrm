import { Form, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import StoreDealController from '@/actions/App/Deal/Controllers/StoreDealController';
import CustomFieldsFormFields from '@/components/custom-fields/custom-fields-form';
import { useDealSources, useDealStatuses } from '@/components/deals/deal-meta';
import FormField from '@/components/form-field';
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
import type { CustomerOption, Option } from '@/types';

/** A company's own name, without the short prefix its picker shows. */
function companyName(option: CustomerOption | undefined): string {
    return option?.name.split(' · ').at(-1) ?? '';
}

/**
 * The new-deal dialog: what it is called, who it is with, what it is worth
 * and where it stands. It starts in the given status (a board column's) or
 * else the team's default open status, owned by whoever adds it. Choosing a
 * company names the deal after it until a name is typed; with no currency
 * chosen it takes the company's. Saving opens the new deal.
 */
export default function CreateDealDialog({
    open,
    onOpenChange,
    members,
    customers,
    contacts,
    currencies,
    statusId = null,
    customerId = null,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    members: CustomerOption[];
    customers: CustomerOption[];
    contacts: CustomerOption[];
    currencies: Option[];
    /** The status to start in, such as the board column it was added from. */
    statusId?: string | null;
    /** The company to start with, such as the one whose Deals tab it was opened from. */
    customerId?: string | null;
}) {
    const currentUserId = usePage().props.auth.user?.id as string | undefined;
    const statuses = useDealStatuses().filter(
        (status) => !status.is_archived && status.category !== 'lost',
    );
    const sources = useDealSources().filter((source) => !source.is_archived);
    const defaultStatus =
        statuses.find((status) => status.id === statusId) ??
        statuses.find(
            (status) => status.is_default && status.category === 'open',
        ) ??
        statuses[0];
    const [openCount, setOpenCount] = useState(0);
    const [name, setName] = useState('');
    const [isNameTyped, setIsNameTyped] = useState(false);
    const [wasOpen, setWasOpen] = useState(false);

    // Starts afresh each time it opens, whoever opens it.
    if (open !== wasOpen) {
        setWasOpen(open);

        if (open) {
            setOpenCount((count) => count + 1);
            setName(
                customerId
                    ? companyName(
                          customers.find(
                              (customer) => customer.id === customerId,
                          ),
                      )
                    : '',
            );
            setIsNameTyped(false);
        }
    }

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] sm:max-w-xl">
                <DialogTitle>New deal</DialogTitle>
                <DialogDescription>
                    Add a sale you are working towards. Pick the company and
                    contact it is with, if you know them.
                </DialogDescription>
                <Form
                    key={openCount}
                    {...StoreDealController.form()}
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
                            <DialogBody className="space-y-5">
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <div className="sm:col-span-2">
                                        <FormField
                                            id="deal-name"
                                            label="Name"
                                            error={errors.name}
                                        >
                                            <Input
                                                id="deal-name"
                                                name="name"
                                                value={name}
                                                onChange={(event) => {
                                                    setName(event.target.value);
                                                    setIsNameTyped(
                                                        event.target.value !==
                                                            '',
                                                    );
                                                }}
                                                placeholder="Acme Pty Ltd — new website"
                                                autoFocus
                                            />
                                        </FormField>
                                    </div>
                                    <FormField
                                        id="deal-customer_id"
                                        label="Company"
                                        error={errors.customer_id}
                                    >
                                        <NativeSelect
                                            id="deal-customer_id"
                                            name="customer_id"
                                            defaultValue={customerId ?? ''}
                                            onChange={(event) => {
                                                if (!isNameTyped) {
                                                    setName(
                                                        companyName(
                                                            customers.find(
                                                                (customer) =>
                                                                    customer.id ===
                                                                    event.target
                                                                        .value,
                                                            ),
                                                        ),
                                                    );
                                                }
                                            }}
                                        >
                                            <option value="">No company</option>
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
                                    <FormField
                                        id="deal-contact_id"
                                        label="Contact"
                                        error={errors.contact_id}
                                    >
                                        <NativeSelect
                                            id="deal-contact_id"
                                            name="contact_id"
                                            defaultValue=""
                                        >
                                            <option value="">No contact</option>
                                            {contacts.map((contact) => (
                                                <option
                                                    key={contact.id}
                                                    value={contact.id}
                                                >
                                                    {contact.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="deal-amount"
                                        label="Amount"
                                        error={errors.amount_in_cents}
                                    >
                                        <Input
                                            id="deal-amount"
                                            name="amount"
                                            type="number"
                                            inputMode="decimal"
                                            min={0}
                                            step="0.01"
                                        />
                                    </FormField>
                                    <FormField
                                        id="deal-currency"
                                        label="Currency"
                                        error={errors.currency}
                                    >
                                        <NativeSelect
                                            id="deal-currency"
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
                                        id="deal-expected_close_on"
                                        label="Expected close"
                                        error={errors.expected_close_on}
                                    >
                                        <Input
                                            id="deal-expected_close_on"
                                            name="expected_close_on"
                                            type="date"
                                        />
                                    </FormField>
                                    <FormField
                                        id="deal-status_id"
                                        label="Status"
                                        error={errors.status_id}
                                    >
                                        <NativeSelect
                                            id="deal-status_id"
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
                                    <FormField
                                        id="deal-source_id"
                                        label="Source"
                                        error={errors.source_id}
                                    >
                                        <NativeSelect
                                            id="deal-source_id"
                                            name="source_id"
                                            defaultValue=""
                                        >
                                            <option value="">None</option>
                                            {sources.map((source) => (
                                                <option
                                                    key={source.id}
                                                    value={source.id}
                                                >
                                                    {source.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="deal-owner_id"
                                        label="Owner"
                                        error={errors.owner_id}
                                    >
                                        <NativeSelect
                                            id="deal-owner_id"
                                            name="owner_id"
                                            defaultValue={currentUserId ?? ''}
                                        >
                                            <option value="">Nobody</option>
                                            {members.map((member) => (
                                                <option
                                                    key={member.id}
                                                    value={member.id}
                                                >
                                                    {member.name}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                </div>

                                <div className="grid gap-5 empty:hidden sm:grid-cols-2">
                                    <CustomFieldsFormFields
                                        target="deal"
                                        errors={errors}
                                    />
                                </div>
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
                                    icon={Plus}
                                    processing={processing}
                                    data-test="save-deal-button"
                                >
                                    Add deal
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
