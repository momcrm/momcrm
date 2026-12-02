import { Form } from '@inertiajs/react';
import { HardDrive, Plus } from 'lucide-react';
import { SubmitButton } from '@/components/submit-button';
import { AssetFields } from '@/components/assets/asset-fields';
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
import StoreAssetController from '@/actions/App/Asset/Controllers/StoreAssetController';
import type { CustomerOption } from '@/types';

/**
 * Adds a device or piece of equipment to a customer without leaving their
 * Assets tab.
 */
export default function CreateAssetDialog({
    customer,
    locations,
    open,
    onOpenChange,
}: {
    customer: CustomerOption;
    locations: CustomerOption[];
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="max-h-[90vh] sm:max-w-xl">
                <DialogHeader>
                    <DialogTitle className="flex items-center gap-2">
                        <span className="flex size-6 items-center justify-center rounded-md bg-muted text-soft-foreground">
                            <HardDrive className="size-3.5" />
                        </span>
                        Add asset
                    </DialogTitle>
                    <DialogDescription>
                        A device or piece of equipment you look after for{' '}
                        {customer.name}.
                    </DialogDescription>
                </DialogHeader>

                {open && (
                    <Form
                        {...StoreAssetController.form(customer.id)}
                        options={{ preserveScroll: true }}
                        onSuccess={() => onOpenChange(false)}
                        className="space-y-5"
                    >
                        {({ processing, errors }) => (
                            <>
                                <DialogBody>
                                    <AssetFields
                                        locations={locations}
                                        errors={errors}
                                    />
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
                                        data-test="save-asset-button"
                                    >
                                        Add asset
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
