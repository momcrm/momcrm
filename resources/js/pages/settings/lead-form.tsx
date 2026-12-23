import {
    SettingsFooter,
    SettingsHeader,
    SettingsRow,
    SettingsSection,
} from '@/components/settings-section';
import { Head, Link, router, useForm } from '@inertiajs/react';
import {
    Check,
    ClipboardList,
    Copy,
    ExternalLink,
    RefreshCw,
} from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import NativeSelect from '@/components/native-select';
import { SubmitButton } from '@/components/submit-button';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { useClipboard } from '@/hooks/use-clipboard';
import { token as regenerateToken, update } from '@/routes/lead-form-settings';
import type { CustomerOption, Option } from '@/types';

type Fields = Record<string, boolean>;

type LeadFormSettings = {
    is_enabled: boolean;
    /** The fields asked for, with whether each must be filled in. */
    fields: Fields;
    owner_id: string | null;
    thank_you_message: string | null;
    /** The form's public address; none until it is first saved. */
    url: string | null;
};

/**
 * Settings → Lead form: the team's public web form, what it asks for, who
 * its leads go to and what it says once sent; then its address and a
 * snippet for the team's own website.
 */
export default function LeadFormSettingsPage({
    form: saved,
    defaultThankYou,
    fieldOptions,
    members,
    honeypot,
}: {
    form: LeadFormSettings;
    defaultThankYou: string;
    fieldOptions: Option[];
    members: CustomerOption[];
    honeypot: string;
}) {
    const form = useForm({
        is_enabled: saved.is_enabled,
        fields: saved.fields,
        owner_id: saved.owner_id ?? '',
        thank_you_message: saved.thank_you_message ?? '',
    });

    const setField = (name: string, state: string) => {
        const fields: Fields = {};

        // Keep the form's order, whichever field changed.
        for (const option of fieldOptions) {
            const current =
                option.value === name
                    ? state
                    : option.value in form.data.fields
                      ? form.data.fields[option.value]
                          ? 'required'
                          : 'optional'
                      : 'hidden';

            if (current !== 'hidden') {
                fields[option.value] = current === 'required';
            }
        }

        form.setData('fields', fields);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();
        form.transform((data) => ({
            ...data,
            owner_id: data.owner_id === '' ? null : data.owner_id,
        }));
        form.put(update.url(), { preserveScroll: true });
    };

    return (
        <>
            <Head title="Lead form" />

            <SettingsHeader
                icon={ClipboardList}
                title="Lead form"
                description="A form anyone can fill in to become one of your leads: link to it, or put it on your own website. Its leads come from the “Web form” source."
            />
            <SettingsSection
                title="The form"
                description="What it asks for, and what happens once it is sent."
            >
                <form onSubmit={submit} className="divide-y">
                    <SettingsRow
                        label="Take enquiries through the form"
                        htmlFor="is_enabled"
                        description="While it is off, its address shows “not found” and nothing sent to it is kept."
                    >
                        <div className="sm:pt-2">
                            <Checkbox
                                id="is_enabled"
                                checked={form.data.is_enabled}
                                onCheckedChange={(checked) =>
                                    form.setData('is_enabled', checked === true)
                                }
                            />
                        </div>
                    </SettingsRow>
                    <SettingsRow
                        label="What it asks for"
                        description="Every lead needs a name, so ask for a first name or an organisation. The message becomes the lead’s first comment."
                        error={form.errors.fields}
                    >
                        <div className="divide-y rounded-lg border">
                            {fieldOptions.map((option) => (
                                <div
                                    key={option.value}
                                    className="flex items-center justify-between gap-4 px-3 py-2"
                                >
                                    <label
                                        htmlFor={`field-${option.value}`}
                                        className="text-sm"
                                    >
                                        {option.label}
                                    </label>
                                    <NativeSelect
                                        id={`field-${option.value}`}
                                        value={
                                            option.value in form.data.fields
                                                ? form.data.fields[option.value]
                                                    ? 'required'
                                                    : 'optional'
                                                : 'hidden'
                                        }
                                        onChange={(event) =>
                                            setField(
                                                option.value,
                                                event.target.value,
                                            )
                                        }
                                        className="w-36"
                                    >
                                        <option value="hidden">
                                            Not asked
                                        </option>
                                        <option value="optional">
                                            Optional
                                        </option>
                                        <option value="required">
                                            Required
                                        </option>
                                    </NativeSelect>
                                </div>
                            ))}
                        </div>
                    </SettingsRow>
                    <SettingsRow
                        label="Give its leads to"
                        htmlFor="owner_id"
                        description="They are told in their inbox of each new lead. With nobody, your team’s owners and admins are told."
                        error={form.errors.owner_id}
                    >
                        <NativeSelect
                            id="owner_id"
                            value={form.data.owner_id}
                            onChange={(event) =>
                                form.setData('owner_id', event.target.value)
                            }
                            className="max-w-xs"
                        >
                            <option value="">Nobody</option>
                            {members.map((member) => (
                                <option key={member.id} value={member.id}>
                                    {member.name}
                                </option>
                            ))}
                        </NativeSelect>
                    </SettingsRow>
                    <SettingsRow
                        label="Thank-you message"
                        htmlFor="thank_you_message"
                        description="What people read once they have sent the form."
                        error={form.errors.thank_you_message}
                    >
                        <Textarea
                            id="thank_you_message"
                            rows={3}
                            value={form.data.thank_you_message}
                            onChange={(event) =>
                                form.setData(
                                    'thank_you_message',
                                    event.target.value,
                                )
                            }
                            placeholder={defaultThankYou}
                        />
                    </SettingsRow>
                    <SettingsFooter>
                        <SubmitButton
                            icon={Check}
                            processing={form.processing}
                            data-test="save-lead-form-button"
                        >
                            Save
                        </SubmitButton>
                    </SettingsFooter>
                </form>
            </SettingsSection>
            <FormAddress
                url={saved.url}
                fields={saved.fields}
                fieldOptions={fieldOptions}
                honeypot={honeypot}
            />
        </>
    );
}

/**
 * Where the form is, and how to put it on the team's own website: a plain
 * HTML form, or JSON sent to the same address.
 */
function FormAddress({
    url,
    fields,
    fieldOptions,
    honeypot,
}: {
    url: string | null;
    fields: Fields;
    fieldOptions: Option[];
    honeypot: string;
}) {
    const [isRenewing, setIsRenewing] = useState(false);

    if (url === null) {
        return (
            <SettingsSection title="Address">
                <p className="px-4 py-3 text-sm text-muted-foreground">
                    Save the form to get its address.
                </p>
            </SettingsSection>
        );
    }

    const snippet = embedSnippet(url, fields, fieldOptions, honeypot);

    return (
        <>
            <SettingsSection
                title="Address"
                description="Share it, or link to it from your website. Anyone with it can send you a lead."
            >
                <div className="space-y-3 p-4">
                    <div className="flex gap-2">
                        <Input
                            readOnly
                            value={url}
                            aria-label="Form address"
                            className="font-mono text-xs"
                            onFocus={(event) => event.target.select()}
                        />
                        <CopyButton text={url} label="Copy address" />
                        <Button variant="outline" size="icon" asChild>
                            <Link
                                href={url}
                                target="_blank"
                                aria-label="Open the form"
                            >
                                <ExternalLink />
                            </Link>
                        </Button>
                    </div>
                    <Button
                        variant="ghost"
                        size="sm"
                        onClick={() => setIsRenewing(true)}
                    >
                        <RefreshCw />
                        New address
                    </Button>
                </div>
            </SettingsSection>

            <SettingsSection
                title="On your website"
                description="Paste this form into a page of your website and style it as you like. People who send it see your thank-you message here."
            >
                <div className="space-y-3 p-4">
                    <div className="relative">
                        <pre className="max-h-72 overflow-auto rounded-lg border bg-muted/50 p-3 text-xs">
                            {snippet}
                        </pre>
                        <div className="absolute top-2 right-2">
                            <CopyButton text={snippet} label="Copy the HTML" />
                        </div>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        Or send the same fields as JSON to the address, with{' '}
                        <code className="text-xs">
                            Accept: application/json
                        </code>
                        . It answers with the thank-you message, or with what
                        was wrong.
                    </p>
                </div>
            </SettingsSection>

            <Dialog open={isRenewing} onOpenChange={setIsRenewing}>
                <DialogContent className="sm:max-w-md">
                    <DialogTitle>Give the form a new address?</DialogTitle>
                    <DialogDescription>
                        The current address stops working at once, on your
                        website too, until you put the new one there. Do this
                        when spam starts arriving through it.
                    </DialogDescription>
                    <DialogFooter>
                        <Button
                            variant="ghost"
                            onClick={() => setIsRenewing(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            onClick={() =>
                                router.post(
                                    regenerateToken.url(),
                                    {},
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => setIsRenewing(false),
                                    },
                                )
                            }
                        >
                            New address
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </>
    );
}

function CopyButton({ text, label }: { text: string; label: string }) {
    const [copied, copy] = useClipboard();

    return (
        <Button
            type="button"
            variant="outline"
            size="icon"
            aria-label={label}
            onClick={() => void copy(text)}
        >
            {copied === text ? <Check /> : <Copy />}
        </Button>
    );
}

const inputTypes: Record<string, string> = {
    email: 'email',
    phone: 'tel',
};

/** A plain HTML form asking for the saved fields, posting to the form. */
function embedSnippet(
    url: string,
    fields: Fields,
    fieldOptions: Option[],
    honeypot: string,
): string {
    const lines = fieldOptions
        .filter((option) => option.value in fields)
        .map((option) => {
            const required = fields[option.value] ? ' required' : '';
            const input =
                option.value === 'message'
                    ? `<textarea name="message" rows="4"${required}></textarea>`
                    : `<input name="${option.value}" type="${inputTypes[option.value] ?? 'text'}"${required}>`;

            return `  <label>${option.label}\n    ${input}\n  </label>`;
        });

    return [
        `<form action="${url}" method="post">`,
        ...lines,
        `  <!-- Leave this hidden and empty: only bots fill it in. -->`,
        `  <input name="${honeypot}" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px">`,
        `  <button type="submit">Send</button>`,
        `</form>`,
    ].join('\n');
}
