import { Head, Link, router, useForm } from '@inertiajs/react';
import { Check, Copy, ExternalLink, RefreshCw } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import { Label } from '@/components/ui/label';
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

            <h1 className="sr-only">Lead form</h1>

            <div className="space-y-10">
                <form onSubmit={submit} className="space-y-6">
                    <Heading
                        variant="small"
                        title="Lead form"
                        description="A form anyone can fill in to become one of your leads: link to it, or put it on your own website. Its leads come from the “Web form” source."
                    />

                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="is_enabled"
                            checked={form.data.is_enabled}
                            onCheckedChange={(checked) =>
                                form.setData('is_enabled', checked === true)
                            }
                        />
                        <div className="grid gap-1">
                            <Label htmlFor="is_enabled">
                                Take enquiries through the form
                            </Label>
                            <p className="text-sm text-muted-foreground">
                                While it is off, its address shows “not found”
                                and nothing sent to it is kept.
                            </p>
                        </div>
                    </div>

                    <div className="grid gap-2">
                        <Label>What it asks for</Label>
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
                        <p className="text-sm text-muted-foreground">
                            Every lead needs a name, so ask for a first name or
                            an organisation. The message becomes the lead’s
                            first comment.
                        </p>
                        <InputError message={form.errors.fields} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="owner_id">Give its leads to</Label>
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
                        <p className="text-sm text-muted-foreground">
                            They are told in their inbox of each new lead. With
                            nobody, your team’s owners and admins are told.
                        </p>
                        <InputError message={form.errors.owner_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="thank_you_message">
                            Thank-you message
                        </Label>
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
                        <p className="text-sm text-muted-foreground">
                            What people read once they have sent the form.
                        </p>
                        <InputError message={form.errors.thank_you_message} />
                    </div>

                    <SubmitButton
                        processing={form.processing}
                        data-test="save-lead-form-button"
                    >
                        Save
                    </SubmitButton>
                </form>

                <FormAddress
                    url={saved.url}
                    fields={saved.fields}
                    fieldOptions={fieldOptions}
                    honeypot={honeypot}
                />
            </div>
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
            <section className="space-y-2">
                <Heading
                    variant="small"
                    title="Address"
                    description="Save the form to get its address."
                />
            </section>
        );
    }

    const snippet = embedSnippet(url, fields, fieldOptions, honeypot);

    return (
        <>
            <section className="space-y-3">
                <Heading
                    variant="small"
                    title="Address"
                    description="Share it, or link to it from your website. Anyone with it can send you a lead."
                />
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
            </section>

            <section className="space-y-3">
                <Heading
                    variant="small"
                    title="On your website"
                    description="Paste this form into a page of your website and style it as you like. People who send it see your thank-you message here."
                />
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
                    <code className="text-xs">Accept: application/json</code>.
                    It answers with the thank-you message, or with what was
                    wrong.
                </p>
            </section>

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
