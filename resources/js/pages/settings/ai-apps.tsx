import { Head, Link } from '@inertiajs/react';
import { Bot, Check, Copy } from 'lucide-react';
import type { ReactNode } from 'react';
import DisconnectAiAppController from '@/actions/App/AiConnection/Controllers/DisconnectAiAppController';
import ConfirmDelete from '@/components/confirm-delete';
import EmptyState from '@/components/empty-state';
import {
    SettingsHeader,
    SettingsRow,
    SettingsSection,
} from '@/components/settings-section';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useClipboard } from '@/hooks/use-clipboard';
import { timeAgo } from '@/lib/format';
import { index } from '@/routes/ai-connections';
import { edit as editTeam } from '@/routes/team';

type Connection = {
    id: string;
    name: string;
    team_name: string | null;
    /** False while the team it works in has AI apps turned off. */
    is_working: boolean;
    can_write: boolean;
    last_used_at: string | null;
    created_at: string | null;
};

function CopyField({ label, value }: { label: string; value: string }) {
    const [copiedText, copy] = useClipboard();

    return (
        <div className="flex items-center gap-2">
            <Input
                readOnly
                value={value}
                aria-label={label}
                className="min-w-0 flex-1 font-mono text-xs"
                onFocus={(event) => event.target.select()}
            />
            <Button
                type="button"
                variant="outline"
                onClick={() => void copy(value)}
            >
                {copiedText === value ? <Check /> : <Copy />}
                {copiedText === value ? 'Copied' : 'Copy'}
            </Button>
        </div>
    );
}

function Steps({ children }: { children: ReactNode }) {
    return <p className="text-sm text-muted-foreground">{children}</p>;
}

/**
 * How to connect an AI app to MomCRM, and the ones the person connected.
 */
export default function AiApps({
    serverUrl,
    team,
    connections,
}: {
    serverUrl: string;
    team: { name: string; allows_ai_apps: boolean; can_update: boolean } | null;
    connections: Connection[];
}) {
    return (
        <>
            <Head title="AI apps" />

            <div className="space-y-8">
                <SettingsHeader
                    icon={Bot}
                    title="AI apps"
                    description="Ask Claude, ChatGPT or another AI app about your tickets and companies. It works with your access, in the one team you choose."
                />

                {team !== null && !team.allows_ai_apps && (
                    <p className="rounded-xl border bg-muted/40 px-4 py-3 text-sm">
                        AI apps are off in {team.name}.{' '}
                        {team.can_update ? (
                            <>
                                You can allow them in{' '}
                                <Link
                                    href={editTeam()}
                                    className="underline underline-offset-4"
                                >
                                    Settings → Team
                                </Link>
                                .
                            </>
                        ) : (
                            'Ask its owner to allow them in Settings → Team.'
                        )}
                    </p>
                )}

                <SettingsSection
                    title="Connect an app"
                    description="Give the app this address. It then sends you here to sign in and choose a team."
                >
                    <SettingsRow label="Address">
                        <CopyField label="Address" value={serverUrl} />
                    </SettingsRow>
                    <SettingsRow label="Claude">
                        <Steps>
                            Open Settings → Connectors, add a custom connector
                            and paste the address.
                        </Steps>
                    </SettingsRow>
                    <SettingsRow label="ChatGPT">
                        <Steps>
                            In Settings, find where apps or connectors are
                            added, create one and paste the address. ChatGPT may
                            ask you to turn on developer mode first.
                        </Steps>
                    </SettingsRow>
                    <SettingsRow label="Cursor">
                        <Steps>
                            Open Settings → MCP, add a server and give it the
                            address as its <code>url</code>.
                        </Steps>
                    </SettingsRow>
                    <SettingsRow
                        label="Claude Code"
                        description="Run this, then /mcp to sign in."
                    >
                        <CopyField
                            label="Claude Code command"
                            value={`claude mcp add --transport http momcrm ${serverUrl}`}
                        />
                    </SettingsRow>
                </SettingsSection>

                <SettingsSection
                    title="Your connected apps"
                    description="Only you see these. Disconnecting one stops it at once."
                >
                    {connections.length === 0 ? (
                        <EmptyState
                            compact
                            icon={Bot}
                            title="No apps yet"
                            description="Apps you connect show here, with when they were last used."
                        />
                    ) : (
                        <ul className="divide-y">
                            {connections.map((connection) => (
                                <li
                                    key={connection.id}
                                    className="flex flex-wrap items-center gap-3 px-4 py-3"
                                >
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate text-sm font-medium">
                                            {connection.name}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {[
                                                connection.team_name,
                                                connection.can_write
                                                    ? 'Can make changes'
                                                    : 'Only looks things up',
                                                connection.is_working
                                                    ? connection.last_used_at
                                                        ? `Used ${timeAgo(connection.last_used_at)}`
                                                        : 'Not used yet'
                                                    : 'Stopped: AI apps are off in this team',
                                            ]
                                                .filter(Boolean)
                                                .join(' · ')}
                                        </p>
                                    </div>
                                    <ConfirmDelete
                                        action={DisconnectAiAppController.form(
                                            connection.id,
                                        )}
                                        trigger="Disconnect"
                                        confirmLabel="Disconnect"
                                        title={`Disconnect ${connection.name}?`}
                                        description="It stops working at once. To use it again, connect it again from the app."
                                    />
                                </li>
                            ))}
                        </ul>
                    )}
                </SettingsSection>
            </div>
        </>
    );
}

AiApps.layout = {
    breadcrumbs: [{ title: 'AI apps', href: index() }],
};
