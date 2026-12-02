import { Check, Plus } from 'lucide-react';
import { Form } from '@inertiajs/react';
import { useState } from 'react';
import { SubmitButton } from '@/components/submit-button';
import HuePicker from '@/components/hue-picker';
import FormField from '@/components/form-field';
import NativeSelect from '@/components/native-select';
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
import { Textarea } from '@/components/ui/textarea';
import StoreGroupController from '@/actions/App/Group/Controllers/StoreGroupController';
import UpdateGroupController from '@/actions/App/Group/Controllers/UpdateGroupController';
import { cn } from '@/lib/utils';
import type { CustomerOption } from '@/types';

export type GroupFormValues = {
    id: string;
    name: string;
    description: string | null;
    hue: number | null;
    lead_id: string | null;
    member_ids: string[];
};

/**
 * Creating a group, or editing one when `group` is given: its name, colour,
 * description, lead and members.
 */
export default function GroupFormDialog({
    open,
    onOpenChange,
    members,
    group,
    canManageMembers = true,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
    members: CustomerOption[];
    group?: GroupFormValues;
    /** Without it the lead and members are left out, so they stay as they are. */
    canManageMembers?: boolean;
}) {
    const [hue, setHue] = useState<number | null | undefined>(
        group ? group.hue : undefined,
    );
    const [memberIds, setMemberIds] = useState<string[]>(
        group?.member_ids ?? [],
    );
    const [leadId, setLeadId] = useState(group?.lead_id ?? '');

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-lg">
                <DialogTitle>{group ? 'Edit group' : 'New group'}</DialogTitle>
                <DialogDescription>
                    A group is a set of people in the team, such as Support or
                    Field techs. Projects can belong to one.
                </DialogDescription>
                <Form
                    {...(group
                        ? UpdateGroupController.form(group.id)
                        : StoreGroupController.form())}
                    options={{ preserveScroll: true }}
                    onSuccess={() => onOpenChange(false)}
                    className="space-y-5"
                >
                    {({ processing, errors }) => (
                        <>
                            <DialogBody className="space-y-5">
                                <FormField
                                    id="group-name"
                                    label="Name"
                                    error={errors.name}
                                >
                                    <Input
                                        id="group-name"
                                        name="name"
                                        defaultValue={group?.name}
                                        required
                                        autoFocus
                                    />
                                </FormField>
                                <div className="grid gap-2">
                                    <span className="text-sm font-medium">
                                        Colour
                                    </span>
                                    <HuePicker
                                        name="hue"
                                        value={hue}
                                        onChange={setHue}
                                    />
                                </div>
                                <FormField
                                    id="group-description"
                                    label="Description"
                                    error={errors.description}
                                >
                                    <Textarea
                                        id="group-description"
                                        name="description"
                                        rows={2}
                                        defaultValue={group?.description ?? ''}
                                    />
                                </FormField>
                                {canManageMembers && (
                                    <>
                                        <FormField
                                            id="group-lead"
                                            label="Lead"
                                            error={errors.lead_id}
                                        >
                                            <NativeSelect
                                                id="group-lead"
                                                name="lead_id"
                                                value={leadId}
                                                onChange={(event) =>
                                                    setLeadId(
                                                        event.target.value,
                                                    )
                                                }
                                            >
                                                <option value="">
                                                    No lead
                                                </option>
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
                                        <div className="grid gap-2">
                                            <span className="text-sm font-medium">
                                                Members
                                            </span>
                                            <div className="flex flex-wrap gap-1.5">
                                                {members.map((member) => {
                                                    const isMember =
                                                        memberIds.includes(
                                                            member.id,
                                                        ) ||
                                                        member.id === leadId;

                                                    return (
                                                        <button
                                                            key={member.id}
                                                            type="button"
                                                            aria-pressed={
                                                                isMember
                                                            }
                                                            disabled={
                                                                member.id ===
                                                                leadId
                                                            }
                                                            onClick={() =>
                                                                setMemberIds(
                                                                    isMember
                                                                        ? memberIds.filter(
                                                                              (
                                                                                  id,
                                                                              ) =>
                                                                                  id !==
                                                                                  member.id,
                                                                          )
                                                                        : [
                                                                              ...memberIds,
                                                                              member.id,
                                                                          ],
                                                                )
                                                            }
                                                            className={cn(
                                                                'rounded-full border px-2.5 py-0.5 text-xs',
                                                                isMember
                                                                    ? 'border-primary/30 bg-primary/8 text-foreground'
                                                                    : 'text-muted-foreground',
                                                            )}
                                                        >
                                                            {member.name}
                                                        </button>
                                                    );
                                                })}
                                            </div>
                                            <input
                                                type="hidden"
                                                name="members_sent"
                                                value="1"
                                            />
                                            {[
                                                ...new Set([
                                                    ...memberIds,
                                                    ...(leadId ? [leadId] : []),
                                                ]),
                                            ].map((id) => (
                                                <input
                                                    key={id}
                                                    type="hidden"
                                                    name="member_ids[]"
                                                    value={id}
                                                />
                                            ))}
                                        </div>
                                    </>
                                )}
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
                                    icon={group ? Check : Plus}
                                    processing={processing}
                                >
                                    {group ? 'Save' : 'Create group'}
                                </SubmitButton>
                            </DialogFooter>
                        </>
                    )}
                </Form>
            </DialogContent>
        </Dialog>
    );
}
