import { Form, usePage } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';
import CustomFieldsFormFields from '@/components/custom-fields/custom-fields-form';
import FormField from '@/components/form-field';
import { useLeadSources, useLeadStatuses } from '@/components/leads/lead-meta';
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
import StoreLeadController from '@/actions/App/Lead/Controllers/StoreLeadController';
import type { CustomerOption, Option } from '@/types';

/**
 * The new-lead dialog: who they are, where they work, and where the lead
 * stands. It starts in the given status (a board column's) or else the
 * team's first open status, owned by whoever adds it; saving opens the new
 * lead.
 */
export default function CreateLeadDialog({
    open,
    onOpenChange,
    members,
    employeeOptions,
    statusId = null,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    members: CustomerOption[];
    employeeOptions: Option[];
    /** The status to start in, such as the board column it was added from. */
    statusId?: string | null;
}) {
    const currentUserId = usePage().props.auth.user?.id as string | undefined;
    const statuses = useLeadStatuses().filter(
        (status) => !status.is_archived && status.category !== 'lost',
    );
    const sources = useLeadSources().filter((source) => !source.is_archived);
    const defaultStatus =
        statuses.find((status) => status.id === statusId) ??
        statuses.find(
            (status) => status.is_default && status.category === 'open',
        ) ??
        statuses[0];
    const [openCount, setOpenCount] = useState(0);

    return (
        <Dialog
            open={open}
            onOpenChange={(next) => {
                if (next) {
                    setOpenCount((count) => count + 1);
                }

                onOpenChange(next);
            }}
        >
            <DialogContent className="max-h-[90vh] sm:max-w-xl">
                <DialogTitle>New lead</DialogTitle>
                <DialogDescription>
                    Add someone who might buy. Give them a name, an
                    organisation, or both.
                </DialogDescription>
                <Form
                    key={openCount}
                    {...StoreLeadController.form()}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <DialogBody className="space-y-5">
                                <div className="grid gap-5 sm:grid-cols-2">
                                    <FormField
                                        id="lead-first_name"
                                        label="First name"
                                        error={errors.first_name}
                                    >
                                        <Input
                                            id="lead-first_name"
                                            name="first_name"
                                            autoFocus
                                        />
                                    </FormField>
                                    <FormField
                                        id="lead-last_name"
                                        label="Last name"
                                        error={errors.last_name}
                                    >
                                        <Input
                                            id="lead-last_name"
                                            name="last_name"
                                        />
                                    </FormField>
                                    <FormField
                                        id="lead-email"
                                        label="Email"
                                        error={errors.email}
                                    >
                                        <Input
                                            id="lead-email"
                                            name="email"
                                            type="email"
                                        />
                                    </FormField>
                                    <FormField
                                        id="lead-mobile_phone"
                                        label="Mobile"
                                        error={errors.mobile_phone}
                                    >
                                        <Input
                                            id="lead-mobile_phone"
                                            name="mobile_phone"
                                            type="tel"
                                        />
                                    </FormField>
                                    <FormField
                                        id="lead-organization"
                                        label="Organisation"
                                        error={errors.organization}
                                    >
                                        <Input
                                            id="lead-organization"
                                            name="organization"
                                        />
                                    </FormField>
                                    <FormField
                                        id="lead-job_title"
                                        label="Job title"
                                        error={errors.job_title}
                                    >
                                        <Input
                                            id="lead-job_title"
                                            name="job_title"
                                        />
                                    </FormField>
                                    <FormField
                                        id="lead-website"
                                        label="Website"
                                        error={errors.website}
                                    >
                                        <Input
                                            id="lead-website"
                                            name="website"
                                            type="url"
                                            placeholder="https://"
                                        />
                                    </FormField>
                                    <FormField
                                        id="lead-employees"
                                        label="Employees"
                                        error={errors.employees}
                                    >
                                        <NativeSelect
                                            id="lead-employees"
                                            name="employees"
                                            defaultValue=""
                                        >
                                            <option value="">Not known</option>
                                            {employeeOptions.map((option) => (
                                                <option
                                                    key={option.value}
                                                    value={option.value}
                                                >
                                                    {option.label}
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="lead-status_id"
                                        label="Status"
                                        error={errors.status_id}
                                    >
                                        <NativeSelect
                                            id="lead-status_id"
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
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    <FormField
                                        id="lead-source_id"
                                        label="Source"
                                        error={errors.source_id}
                                    >
                                        <NativeSelect
                                            id="lead-source_id"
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
                                        id="lead-owner_id"
                                        label="Owner"
                                        error={errors.owner_id}
                                    >
                                        <NativeSelect
                                            id="lead-owner_id"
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
                                        target="lead"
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
                                    data-test="save-lead-button"
                                >
                                    Add lead
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
