import { Check, Plus } from 'lucide-react';
import { Form, Link, usePage } from '@inertiajs/react';
import { SubmitButton } from '@/components/submit-button';
import CustomFieldsFormFields from '@/components/custom-fields/custom-fields-form';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { DialogBody, DialogFooter } from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { liveOrInUse } from '@/components/tickets/ticket-meta';
import type { Contact, CustomerOption } from '@/types';

type Action = { action: string; method: 'post' | 'put' };

export default function ContactForm({
    action,
    contact,
    customers,
    customerId,
    submitLabel,
    cancelHref,
    onCancel,
    onSuccess,
}: {
    action: Action;
    contact?: Contact;
    customers: CustomerOption[];
    customerId?: string | null;
    submitLabel: string;
    /** A page's way back; a dialog passes `onCancel` and `onSuccess` instead. */
    cancelHref?: string;
    onCancel?: () => void;
    onSuccess?: () => void;
}) {
    const contactRoles = liveOrInUse(
        usePage().props.choices?.contact_role ?? [],
        [contact?.contact_role_id],
    );

    const Body = onCancel ? DialogBody : 'div';

    return (
        <Form
            {...action}
            options={onSuccess ? { preserveScroll: true } : undefined}
            onSuccess={onSuccess}
            className={onCancel ? 'space-y-5' : 'max-w-2xl space-y-6'}
        >
            {({ processing, errors }) => (
                <>
                    <Body className={onCancel ? 'space-y-5' : 'space-y-6'}>
                        <FormField
                            id="contact-customer_id"
                            label="Company"
                            error={errors.customer_id}
                        >
                            <NativeSelect
                                id="contact-customer_id"
                                name="customer_id"
                                defaultValue={
                                    contact?.customer_id ?? customerId ?? ''
                                }
                                required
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

                        <div className="grid gap-6 sm:grid-cols-2">
                            <FormField
                                id="contact-first_name"
                                label="First name"
                                error={errors.first_name}
                            >
                                <Input
                                    id="contact-first_name"
                                    name="first_name"
                                    defaultValue={contact?.first_name}
                                    required
                                    autoFocus
                                />
                            </FormField>
                            <FormField
                                id="contact-last_name"
                                label="Last name"
                                error={errors.last_name}
                            >
                                <Input
                                    id="contact-last_name"
                                    name="last_name"
                                    defaultValue={contact?.last_name ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="contact-email"
                                label="Email"
                                error={errors.email}
                            >
                                <Input
                                    id="contact-email"
                                    name="email"
                                    type="email"
                                    defaultValue={contact?.email ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="contact-position"
                                label="Position"
                                error={errors.position}
                            >
                                <Input
                                    id="contact-position"
                                    name="position"
                                    defaultValue={contact?.position ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="contact-work_phone"
                                label="Work phone"
                                error={errors.work_phone}
                            >
                                <Input
                                    id="contact-work_phone"
                                    name="work_phone"
                                    type="tel"
                                    defaultValue={contact?.work_phone ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="contact-mobile_phone"
                                label="Mobile"
                                error={errors.mobile_phone}
                            >
                                <Input
                                    id="contact-mobile_phone"
                                    name="mobile_phone"
                                    type="tel"
                                    defaultValue={contact?.mobile_phone ?? ''}
                                />
                            </FormField>
                            <FormField
                                id="contact-contact_role_id"
                                label="Contact role"
                                error={errors.contact_role_id}
                            >
                                <NativeSelect
                                    id="contact-contact_role_id"
                                    name="contact_role_id"
                                    defaultValue={
                                        contact?.contact_role_id ?? ''
                                    }
                                >
                                    <option value="">No role</option>
                                    {contactRoles.map((role) => (
                                        <option key={role.id} value={role.id}>
                                            {role.name}
                                        </option>
                                    ))}
                                </NativeSelect>
                            </FormField>
                        </div>

                        <div className="grid gap-6 empty:hidden sm:grid-cols-2">
                            <CustomFieldsFormFields
                                target="contact"
                                values={contact?.custom_fields}
                                errors={errors}
                            />
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="contact-is_primary"
                                name="is_primary"
                                value="1"
                                defaultChecked={contact?.is_primary}
                            />
                            <Label htmlFor="contact-is_primary">
                                Primary contact for this company
                            </Label>
                        </div>

                        <div className="flex items-center gap-2">
                            <Checkbox
                                id="contact-receives_invoices"
                                name="receives_invoices"
                                value="1"
                                defaultChecked={contact?.receives_invoices}
                            />
                            <Label htmlFor="contact-receives_invoices">
                                Gets invoices by email
                            </Label>
                        </div>

                        <div className="flex items-start gap-2">
                            <Checkbox
                                id="contact-portal_access"
                                name="portal_access"
                                value="1"
                                defaultChecked={contact?.portal_access}
                                className="mt-0.5"
                            />
                            <div className="grid gap-1">
                                <Label htmlFor="contact-portal_access">
                                    Can sign in to the company portal
                                </Label>
                                <p className="text-xs text-muted-foreground">
                                    What they see there is set by the company
                                    contact access rules.
                                </p>
                            </div>
                        </div>
                    </Body>

                    {onCancel ? (
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="ghost"
                                onClick={onCancel}
                            >
                                Cancel
                            </Button>
                            <SubmitButton
                                icon={contact ? Check : Plus}
                                processing={processing}
                                data-test="save-contact-button"
                            >
                                {submitLabel}
                            </SubmitButton>
                        </DialogFooter>
                    ) : (
                        <div className="flex items-center gap-2">
                            <SubmitButton
                                icon={contact ? Check : Plus}
                                processing={processing}
                                data-test="save-contact-button"
                            >
                                {submitLabel}
                            </SubmitButton>
                            <Button variant="ghost" asChild>
                                <Link href={cancelHref ?? ''}>Cancel</Link>
                            </Button>
                        </div>
                    )}
                </>
            )}
        </Form>
    );
}
