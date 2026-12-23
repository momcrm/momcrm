import EmptyState from '@/components/empty-state';
import { SettingsHeader } from '@/components/settings-section';
import { Form, Head, Link, router, usePage } from '@inertiajs/react';
import { Mail, Plug, Plus } from 'lucide-react';
import { useState } from 'react';
import { SubmitButton } from '@/components/submit-button';
import ConfirmDelete from '@/components/confirm-delete';
import FormField from '@/components/form-field';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import SoftBadge from '@/components/soft-badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogBody,
    DialogClose,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { timeAgo } from '@/lib/format';
import { index as connectorsIndex } from '@/routes/connectors';
import { destroy, store, sync, update } from '@/routes/mailboxes';
import type { Mailbox, MailConnector } from '@/types';

type GroupOption = { id: string; name: string };

export default function Email({
    mailboxes,
    groups,
    connectors,
}: {
    mailboxes: Mailbox[];
    groups: GroupOption[];
    connectors: MailConnector[];
}) {
    const { canManageConnectors } = usePage().props;
    const [adding, setAdding] = useState(false);
    const [connectorId, setConnectorId] = useState(connectors[0]?.id ?? '');
    const connector = connectors.find((item) => item.id === connectorId);
    const canAdd = connectors.length > 0;

    const save = (mailbox: Mailbox, changes: Partial<Mailbox>) =>
        router.put(
            update.url(mailbox.id),
            {
                group_id: mailbox.group_id,
                auto_create_tickets: mailbox.auto_create_tickets,
                ...changes,
            },
            { preserveScroll: true },
        );

    return (
        <>
            <Head title="Email" />

            <div className="space-y-8">
                <SettingsHeader
                    icon={Mail}
                    title="Email"
                    description="Mail sent to these mailboxes opens tickets. A mailbox is read and sent through a connected account, and only mail that arrives after it is added is read."
                    action={
                        canAdd && (
                            <Button
                                size="sm"
                                className="shrink-0"
                                onClick={() => setAdding(true)}
                            >
                                <Plus />
                                Add mailbox
                            </Button>
                        )
                    }
                />

                {!canAdd && (
                    <EmptyState
                        icon={Plug}
                        title="Connect an account first"
                        description="Connect one that can do email, then add its mailbox here."
                        action={
                            canManageConnectors && (
                                <Button asChild variant="outline">
                                    <Link href={connectorsIndex()}>
                                        Go to Connectors
                                    </Link>
                                </Button>
                            )
                        }
                    />
                )}

                {canAdd && mailboxes.length === 0 && (
                    <EmptyState
                        icon={Mail}
                        title="No mailboxes yet"
                        description="Add one, and mail sent to it opens tickets."
                    />
                )}

                {mailboxes.length > 0 && (
                    <ul className="space-y-3">
                        {mailboxes.map((mailbox) => (
                            <li
                                key={mailbox.id}
                                className="space-y-4 rounded-xl border bg-card p-4 shadow-xs"
                            >
                                <div className="flex items-start gap-2">
                                    <div className="min-w-0 flex-1 space-y-1">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <span className="font-medium break-all">
                                                {mailbox.address}
                                            </span>
                                            {mailbox.status === 'connected' ? (
                                                <SoftBadge tone="success">
                                                    Connected
                                                </SoftBadge>
                                            ) : (
                                                <SoftBadge tone="warning">
                                                    Needs reconnecting
                                                </SoftBadge>
                                            )}
                                            {mailbox.is_shared && (
                                                <SoftBadge tone="neutral">
                                                    Shared mailbox
                                                </SoftBadge>
                                            )}
                                        </div>
                                        <p className="text-sm text-muted-foreground">
                                            {[
                                                mailbox.display_name,
                                                mailbox.connector_type
                                                    ? `Through ${mailbox.connector_type} (${mailbox.connector_name})`
                                                    : null,
                                                mailbox.last_synced_at
                                                    ? `Checked ${timeAgo(mailbox.last_synced_at)}`
                                                    : 'Not checked yet',
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                        {mailbox.last_error && (
                                            <p className="text-sm text-destructive">
                                                {mailbox.last_error}
                                            </p>
                                        )}
                                    </div>
                                    {mailbox.status !== 'connected' &&
                                        canManageConnectors && (
                                            <Button asChild size="sm">
                                                <Link href={connectorsIndex()}>
                                                    Reconnect in Connectors
                                                </Link>
                                            </Button>
                                        )}
                                </div>

                                <div className="flex flex-wrap items-end justify-between gap-3 border-t pt-4">
                                    <div className="flex flex-wrap items-end gap-4">
                                        <div className="grid gap-1.5">
                                            <Label
                                                htmlFor={`mailbox-group-${mailbox.id}`}
                                            >
                                                New tickets go to
                                            </Label>
                                            <NativeSelect
                                                id={`mailbox-group-${mailbox.id}`}
                                                className="w-48"
                                                value={mailbox.group_id ?? ''}
                                                onChange={(event) =>
                                                    save(mailbox, {
                                                        group_id:
                                                            event.target
                                                                .value || null,
                                                    })
                                                }
                                            >
                                                <option value="">
                                                    No group
                                                </option>
                                                {groups.map((group) => (
                                                    <option
                                                        key={group.id}
                                                        value={group.id}
                                                    >
                                                        {group.name}
                                                    </option>
                                                ))}
                                            </NativeSelect>
                                        </div>
                                        <div className="flex h-control-md items-center gap-2">
                                            <Checkbox
                                                id={`mailbox-auto-create-${mailbox.id}`}
                                                checked={
                                                    mailbox.auto_create_tickets
                                                }
                                                onCheckedChange={(checked) =>
                                                    save(mailbox, {
                                                        auto_create_tickets:
                                                            checked === true,
                                                    })
                                                }
                                            />
                                            <Label
                                                htmlFor={`mailbox-auto-create-${mailbox.id}`}
                                                className="text-sm font-normal"
                                            >
                                                Open a ticket for new mail
                                            </Label>
                                        </div>
                                    </div>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            variant="outline"
                                            disabled={
                                                mailbox.status !== 'connected'
                                            }
                                            onClick={() =>
                                                router.post(
                                                    sync.url(mailbox.id),
                                                    {},
                                                    { preserveScroll: true },
                                                )
                                            }
                                        >
                                            Check now
                                        </Button>
                                        <ConfirmDelete
                                            action={destroy.form(mailbox.id)}
                                            trigger="Remove"
                                            confirmLabel="Remove"
                                            title={`Remove ${mailbox.address}?`}
                                            description="MomCRM stops reading this mailbox and can no longer send from it. The account it goes through stays connected, and tickets it already opened stay."
                                        />
                                    </div>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </div>

            <Dialog open={adding} onOpenChange={setAdding}>
                <DialogContent>
                    <DialogTitle>Add a mailbox</DialogTitle>
                    <DialogDescription>
                        Choose the connected account to read and send the
                        mailbox through.
                    </DialogDescription>
                    <Form
                        {...store.form()}
                        className="space-y-4"
                        resetOnSuccess
                        onSuccess={() => setAdding(false)}
                    >
                        {({ errors, processing }) => (
                            <>
                                <DialogBody className="space-y-4">
                                    <FormField
                                        id="mailbox-connector"
                                        label="Connected account"
                                        error={errors.connector_id}
                                    >
                                        <NativeSelect
                                            id="mailbox-connector"
                                            name="connector_id"
                                            value={connectorId}
                                            onChange={(event) =>
                                                setConnectorId(
                                                    event.target.value,
                                                )
                                            }
                                        >
                                            {connectors.map((item) => (
                                                <option
                                                    key={item.id}
                                                    value={item.id}
                                                >
                                                    {item.has_own_mailbox
                                                        ? item.account
                                                        : item.name}{' '}
                                                    ({item.type_label})
                                                </option>
                                            ))}
                                        </NativeSelect>
                                    </FormField>
                                    {connector?.shared_mailboxes ? (
                                        <FormField
                                            id="mailbox-address"
                                            label={
                                                connector.has_own_mailbox
                                                    ? 'Shared mailbox address'
                                                    : 'Address'
                                            }
                                            hint={
                                                connector.has_own_mailbox
                                                    ? `Leave empty to add ${connector.account} itself. For a shared mailbox, such as support@yourcompany.com, the account must be able to open it.`
                                                    : `An address on one of ${connector.name}'s domains, such as support@yourcompany.com. Mail sent to it becomes tickets.`
                                            }
                                            error={errors.address}
                                        >
                                            <Input
                                                id="mailbox-address"
                                                name="address"
                                                type="email"
                                                placeholder={
                                                    connector.has_own_mailbox
                                                        ? 'Optional'
                                                        : 'support@yourcompany.com'
                                                }
                                                required={
                                                    !connector.has_own_mailbox
                                                }
                                                autoComplete="off"
                                            />
                                        </FormField>
                                    ) : (
                                        <InputError message={errors.address} />
                                    )}
                                </DialogBody>
                                <DialogFooter className="gap-2">
                                    <DialogClose asChild>
                                        <Button
                                            variant="secondary"
                                            type="button"
                                        >
                                            Cancel
                                        </Button>
                                    </DialogClose>
                                    <SubmitButton
                                        icon={Plus}
                                        processing={processing}
                                    >
                                        Add mailbox
                                    </SubmitButton>
                                </DialogFooter>
                            </>
                        )}
                    </Form>
                </DialogContent>
            </Dialog>
        </>
    );
}
