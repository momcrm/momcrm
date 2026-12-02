import { Plus } from 'lucide-react';
import { Form } from '@inertiajs/react';
import { SubmitButton } from '@/components/submit-button';
import { ContactFields } from '@/components/contacts/contact-fields';
import { Button } from '@/components/ui/button';
import { DialogBody, DialogFooter } from '@/components/ui/dialog';
import type { CustomerOption } from '@/types';

type Action = { action: string; method: 'post' | 'put' };

/**
 * The new-contact dialog's form. An existing contact is changed in its sheet.
 */
export default function ContactForm({
    action,
    customers,
    customerId,
    submitLabel,
    onCancel,
    onSuccess,
}: {
    action: Action;
    customers: CustomerOption[];
    customerId?: string | null;
    submitLabel: string;
    onCancel: () => void;
    onSuccess: () => void;
}) {
    return (
        <Form
            {...action}
            options={{ preserveScroll: true }}
            onSuccess={onSuccess}
            className="space-y-5"
        >
            {({ processing, errors }) => (
                <>
                    <DialogBody>
                        <ContactFields
                            customers={customers}
                            customerId={customerId}
                            errors={errors}
                            autoFocus
                        />
                    </DialogBody>

                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={onCancel}
                        >
                            Cancel
                        </Button>
                        <SubmitButton
                            icon={Plus}
                            processing={processing}
                            data-test="save-contact-button"
                        >
                            {submitLabel}
                        </SubmitButton>
                    </DialogFooter>
                </>
            )}
        </Form>
    );
}
