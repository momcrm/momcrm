import { Form } from '@inertiajs/react';
import { MapPin, Plus } from 'lucide-react';
import { SubmitButton } from '@/components/submit-button';
import { LocationFields } from '@/components/locations/location-fields';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import StoreLocationController from '@/actions/App/Location/Controllers/StoreLocationController';
import type { CustomerOption } from '@/types';

/**
 * Adds an office or site to a customer without leaving their Locations tab.
 */
export default function CreateLocationDialog({
    customer,
    open,
    onOpenChange,
}: {
    customer: CustomerOption;
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <span className="flex size-6 items-center justify-center rounded-md bg-muted text-soft-foreground">
                            <MapPin className="size-3.5" />
                        </span>
                        Add location
                    </DialogTitle>
                    <DialogDescription>
                        An office or site of {customer.name}.
                    </DialogDescription>
                </DialogHeader>

                {open && (
                    <Form
                        {...StoreLocationController.form(customer.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => onOpenChange(false)}
                        className="space-y-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <DialogBody>
                                    <LocationFields errors={errors} autoFocus />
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
                                        data-test="save-location-button"
                                    >
                                        Add location
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                )}
            </DialogContent>
        </Dialog>
    );
}
