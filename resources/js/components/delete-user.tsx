import { Form } from '@inertiajs/react';
import { useState } from 'react';
import DeleteProfileController from '@/actions/App/User/Controllers/DeleteProfileController';
import { useConfirmIdentity } from '@/components/auth/confirm-identity-dialog';
import { SettingsSection } from '@/components/settings-section';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';

export default function DeleteUser() {
    const confirmIdentity = useConfirmIdentity();
    const [isOpen, setIsOpen] = useState(false);

    const open = async () => {
        if (await confirmIdentity()) {
            setIsOpen(true);
        }
    };

    return (
        <SettingsSection
            tone="destructive"
            title="Delete account"
            description="Delete your account and all of its resources"
        >
            <div className="flex flex-wrap items-center justify-between gap-4 px-4 py-3.5">
                <p className="text-sm text-muted-foreground">
                    Please proceed with caution, this cannot be undone.
                </p>
                <Button
                    variant="destructive"
                    onClick={() => void open()}
                    data-test="delete-user-button"
                >
                    Delete account
                </Button>
                <Dialog open={isOpen} onOpenChange={setIsOpen}>
                    <DialogContent>
                        <DialogTitle>
                            Are you sure you want to delete your account?
                        </DialogTitle>
                        <DialogDescription>
                            Your account and every team you own will be
                            permanently deleted, with everything in them. This
                            cannot be undone.
                        </DialogDescription>

                        <Form
                            {...DeleteProfileController.form()}
                            options={{ preserveScroll: true }}
                        >
                            {({ processing }) => (
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            type="button"
                                            variant="secondary"
                                        >
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <Button
                                        type="submit"
                                        variant="destructive"
                                        disabled={processing}
                                        data-test="confirm-delete-user-button"
                                    >
                                        Delete account
                                    </Button>
                                </DialogFooter>
                            )}
                        </Form>
                    </DialogContent>
                </Dialog>
            </div>
        </SettingsSection>
    );
}
