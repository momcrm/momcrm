import { Link, router } from '@inertiajs/react';
import { useState } from 'react';
import UpdateAiAppsAccessController from '@/actions/App/Team/Controllers/UpdateAiAppsAccessController';
import { useConfirmIdentity } from '@/components/auth/confirm-identity-dialog';
import { SettingsRow } from '@/components/settings-section';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';
import { index as aiConnectionsIndex } from '@/routes/ai-connections';

/**
 * Whether the team's members can connect AI apps such as Claude to it.
 */
export default function AiAppsAccessForm({
    allowsAiApps,
    canUpdate,
}: {
    allowsAiApps: boolean;
    canUpdate: boolean;
}) {
    const confirmIdentity = useConfirmIdentity();
    const [isSaving, setIsSaving] = useState(false);

    const save = async () => {
        if (!(await confirmIdentity())) {
            return;
        }

        router.visit(UpdateAiAppsAccessController(), {
            data: { allows_ai_apps: !allowsAiApps },
            preserveScroll: true,
            onStart: () => setIsSaving(true),
            onFinish: () => setIsSaving(false),
        });
    };

    return (
        <SettingsRow
            label="AI apps"
            description="Let members connect apps such as Claude or ChatGPT. An app sees what the member who connected it can see, and changes things only if they let it. What it reads goes to the company that runs it."
        >
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="text-sm">
                    {allowsAiApps ? 'Allowed' : 'Off'}
                    {allowsAiApps && (
                        <>
                            {' · '}
                            <Link
                                href={aiConnectionsIndex()}
                                className="underline underline-offset-4"
                            >
                                Connect one
                            </Link>
                        </>
                    )}
                </p>
                {canUpdate && (
                    <Button
                        type="button"
                        variant="outline"
                        disabled={isSaving}
                        onClick={() => void save()}
                    >
                        {isSaving && <Spinner />}
                        {allowsAiApps ? 'Turn off' : 'Allow AI apps'}
                    </Button>
                )}
            </div>
        </SettingsRow>
    );
}
