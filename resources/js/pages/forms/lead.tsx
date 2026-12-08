import { Form, Head } from '@inertiajs/react';
import { CircleCheck, Send } from 'lucide-react';
import SubmitLeadFormController from '@/actions/App/LeadForm/Controllers/SubmitLeadFormController';
import FormField from '@/components/form-field';
import { SubmitButton } from '@/components/submit-button';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';

type Field = { name: string; label: string; required: boolean };

const inputTypes: Record<string, string> = {
    email: 'email',
    phone: 'tel',
};

const autoCompletes: Record<string, string> = {
    first_name: 'given-name',
    last_name: 'family-name',
    email: 'email',
    phone: 'tel',
    organization: 'organization',
    website: 'url',
};

/**
 * A team's lead form, for anyone with its address: what it asks for, then
 * the team's thank you once sent. It has no app around it, only the team's
 * name.
 */
export default function LeadForm({
    teamName,
    fields,
    token,
    honeypot,
    thankYou,
}: {
    teamName: string;
    fields: Field[];
    token: string;
    /** The field people never see, which only bots fill in. */
    honeypot: string;
    /** Set once the form was sent. */
    thankYou: string | null;
}) {
    return (
        <div className="flex min-h-svh flex-col items-center justify-center bg-muted/40 px-4 py-10">
            <Head title={`Contact ${teamName}`} />

            <main className="w-full max-w-md rounded-xl border bg-card p-6 shadow-sm sm:p-8">
                <p className="text-sm font-medium text-muted-foreground">
                    {teamName}
                </p>

                {thankYou !== null ? (
                    <div className="mt-6 space-y-3 text-center">
                        <CircleCheck className="mx-auto size-10 text-emerald-600" />
                        <h1 className="text-xl font-semibold">Sent</h1>
                        <p className="whitespace-pre-line text-muted-foreground">
                            {thankYou}
                        </p>
                    </div>
                ) : (
                    <>
                        <h1 className="mt-1 text-xl font-semibold">
                            Get in touch
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Leave your details and we will get back to you.
                        </p>

                        <Form
                            {...SubmitLeadFormController.form(token)}
                            className="mt-6 space-y-5"
                        >
                            {({ processing, errors }) => (
                                <>
                                    {fields.map((field) => (
                                        <FormField
                                            key={field.name}
                                            id={`lead-${field.name}`}
                                            label={
                                                field.required
                                                    ? field.label
                                                    : `${field.label} (optional)`
                                            }
                                            error={
                                                errors[
                                                    field.name as keyof typeof errors
                                                ]
                                            }
                                        >
                                            {field.name === 'message' ? (
                                                <Textarea
                                                    id={`lead-${field.name}`}
                                                    name={field.name}
                                                    rows={4}
                                                    required={field.required}
                                                />
                                            ) : (
                                                <Input
                                                    id={`lead-${field.name}`}
                                                    name={field.name}
                                                    type={
                                                        inputTypes[
                                                            field.name
                                                        ] ?? 'text'
                                                    }
                                                    inputMode={
                                                        field.name === 'website'
                                                            ? 'url'
                                                            : undefined
                                                    }
                                                    autoComplete={
                                                        autoCompletes[
                                                            field.name
                                                        ]
                                                    }
                                                    required={field.required}
                                                />
                                            )}
                                        </FormField>
                                    ))}

                                    {/* Hidden from people; bots fill it in. */}
                                    <div
                                        aria-hidden
                                        className="absolute -left-[9999px] h-px w-px overflow-hidden"
                                    >
                                        <label htmlFor={`lead-${honeypot}`}>
                                            Leave this empty
                                        </label>
                                        <input
                                            id={`lead-${honeypot}`}
                                            name={honeypot}
                                            tabIndex={-1}
                                            autoComplete="off"
                                        />
                                    </div>

                                    <SubmitButton
                                        icon={Send}
                                        processing={processing}
                                        className="w-full"
                                        data-test="send-lead-form-button"
                                    >
                                        Send
                                    </SubmitButton>
                                </>
                            )}
                        </Form>
                    </>
                )}
            </main>

            <p className="mt-6 text-xs text-subtle-foreground">
                Powered by MomCRM
            </p>
        </div>
    );
}
