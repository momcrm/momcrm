import { Form } from '@inertiajs/react';
import { Link2 } from 'lucide-react';
import FormField from '@/components/form-field';
import { SubmitButton } from '@/components/submit-button';
import { Input } from '@/components/ui/input';
import { coolify, railway } from '@/routes/environment/update';

/**
 * Connects MomCRM to the host that hands it its variables, so the
 * Environment page can edit them there. The same token also lets MomCRM
 * update itself in one click.
 */
export default function ConnectHost({ host }: { host: 'coolify' | 'railway' }) {
    if (host === 'railway') {
        return (
            <Form
                {...railway.form()}
                options={{ preserveScroll: true }}
                className="space-y-3 text-sm"
            >
                {({ processing, errors }) => (
                    <>
                        <ol className="list-decimal space-y-1 pl-5 text-muted-foreground">
                            <li>
                                In your Railway project, open Settings → Tokens.
                            </li>
                            <li>
                                Create a token for the environment MomCRM runs
                                in, and paste it here.
                            </li>
                        </ol>
                        <FormField
                            id="connect-railway-token"
                            label="Project token"
                            hint="Kept encrypted. It reaches only that one environment."
                            error={errors.token}
                        >
                            <Input
                                id="connect-railway-token"
                                name="token"
                                type="password"
                                autoComplete="off"
                                required
                            />
                        </FormField>
                        <SubmitButton
                            size="sm"
                            icon={Link2}
                            processing={processing}
                        >
                            Connect Railway
                        </SubmitButton>
                    </>
                )}
            </Form>
        );
    }

    return (
        <Form
            {...coolify.form()}
            options={{ preserveScroll: true }}
            className="space-y-3 text-sm"
        >
            {({ processing, errors }) => (
                <>
                    <ol className="list-decimal space-y-1 pl-5 text-muted-foreground">
                        <li>
                            In Coolify, turn on Settings → Advanced → API
                            access.
                        </li>
                        <li>
                            Under Keys &amp; Tokens → API tokens, create one
                            with the read, read:sensitive, write, delete and
                            deploy permissions.
                        </li>
                        <li>
                            Copy the Deploy Webhook from MomCRM&apos;s Webhooks
                            tab.
                        </li>
                    </ol>
                    <FormField
                        id="connect-coolify-webhook"
                        label="Deploy Webhook"
                        error={errors.webhook_url}
                    >
                        <Input
                            id="connect-coolify-webhook"
                            name="webhook_url"
                            placeholder="https://coolify.example.com/api/v1/deploy?uuid=…"
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <FormField
                        id="connect-coolify-token"
                        label="API token"
                        hint="Kept encrypted, and used only to edit MomCRM's variables and update it."
                        error={errors.token}
                    >
                        <Input
                            id="connect-coolify-token"
                            name="token"
                            type="password"
                            autoComplete="off"
                            required
                        />
                    </FormField>
                    <SubmitButton
                        size="sm"
                        icon={Link2}
                        processing={processing}
                    >
                        Connect Coolify
                    </SubmitButton>
                </>
            )}
        </Form>
    );
}
