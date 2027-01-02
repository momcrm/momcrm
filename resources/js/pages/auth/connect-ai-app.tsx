import { Head, Link, usePage } from '@inertiajs/react';
import { Check, X } from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import NativeSelect from '@/components/native-select';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import { edit as editTeam } from '@/routes/team';
import { approve, deny } from '@/routes/passport/authorizations';

type Team = { id: string; name: string; allows_ai_apps: boolean };

/**
 * Asks whether an AI app may work in one of the person's teams. Both answers
 * are plain forms: they lead to the app's own address, which Inertia can't
 * follow.
 */
export default function ConnectAiApp({
    appName,
    returnsTo,
    email,
    authToken,
    csrfToken,
    teams,
    selectedTeamId,
    canWrite,
}: {
    appName: string;
    /** Where the app is. Its name can be made up, this can't. */
    returnsTo: { address: string; is_this_computer: boolean };
    email: string;
    authToken: string;
    csrfToken: string;
    teams: Team[];
    /** Null when none of their teams allows AI apps. */
    selectedTeamId: string | null;
    /** Whether they let this app make changes when they last connected it. */
    canWrite: boolean;
}) {
    const { errors } = usePage().props;
    const [isAnswered, setIsAnswered] = useState(false);
    const isAllowed = selectedTeamId !== null;

    const hidden = (
        <>
            <input type="hidden" name="_token" value={csrfToken} />
            <input type="hidden" name="auth_token" value={authToken} />
        </>
    );

    return (
        <>
            <Head title={`Connect ${appName}`} />

            <p className="text-center text-sm text-muted-foreground">
                <span className="font-medium text-foreground">{appName}</span>{' '}
                wants to work in MomCRM as you, {email}. It sends you back to{' '}
                <span className="font-medium break-all text-foreground">
                    {returnsTo.address}
                </span>
                {returnsTo.is_this_computer && ', an app on this computer'}. If
                you didn't just ask for this, choose Cancel.
            </p>

            {isAllowed ? (
                <form
                    {...approve.form()}
                    id="connect-ai-app"
                    className="flex flex-col gap-5"
                    onSubmit={() => setIsAnswered(true)}
                >
                    {hidden}

                    <div className="grid gap-2">
                        <Label htmlFor="team_id">Team it works in</Label>
                        <NativeSelect
                            id="team_id"
                            name="team_id"
                            defaultValue={selectedTeamId}
                        >
                            {teams.map((team) => (
                                <option
                                    key={team.id}
                                    value={team.id}
                                    disabled={!team.allows_ai_apps}
                                >
                                    {team.allows_ai_apps
                                        ? team.name
                                        : `${team.name} (AI apps are off)`}
                                </option>
                            ))}
                        </NativeSelect>
                        <InputError message={errors.team_id} />
                    </div>

                    <div className="flex items-start gap-3">
                        <Checkbox
                            id="can_write"
                            name="can_write"
                            value="1"
                            defaultChecked={canWrite}
                            aria-describedby="can_write_description"
                            className="mt-0.5"
                        />
                        <div className="grid gap-1">
                            <Label htmlFor="can_write">
                                Let it make changes
                            </Label>
                            <p
                                id="can_write_description"
                                className="text-sm text-muted-foreground"
                            >
                                It can open and update tickets, add internal
                                notes, log unbilled time, and add contacts,
                                leads and tasks. They show as done by you. A
                                contact or lead it adds can start getting emails
                                from a running sequence, as when you add one.
                            </p>
                            <InputError message={errors.can_write} />
                        </div>
                    </div>

                    <ul className="space-y-2 text-sm text-muted-foreground">
                        <li className="flex gap-2">
                            <Check className="mt-0.5 size-4 shrink-0 text-foreground" />
                            It can look up what you can see in that team. What
                            it reads goes to the company that runs it.
                        </li>
                        <li className="flex gap-2">
                            <X className="mt-0.5 size-4 shrink-0 text-foreground" />
                            It can't see secrets, reply to customers, delete
                            anything or change billing.
                        </li>
                        <li className="flex gap-2">
                            <X className="mt-0.5 size-4 shrink-0 text-foreground" />
                            It can't see what people write to a connected Gmail
                            mailbox.
                        </li>
                    </ul>
                </form>
            ) : (
                <p className="text-center text-sm">
                    {teams.length === 1
                        ? `${teams[0].name} has AI apps turned off.`
                        : 'None of your teams allows AI apps.'}{' '}
                    Its owner can allow them in{' '}
                    <Link
                        href={editTeam()}
                        className="underline underline-offset-4"
                    >
                        Settings → Team
                    </Link>
                    .
                </p>
            )}

            <div className="flex flex-col gap-3">
                {isAllowed && (
                    <Button
                        type="submit"
                        form="connect-ai-app"
                        disabled={isAnswered}
                        data-test="connect-ai-app-button"
                    >
                        Connect {appName}
                    </Button>
                )}
                <form
                    {...deny.form()}
                    className="flex flex-col"
                    onSubmit={() => setIsAnswered(true)}
                >
                    {hidden}
                    <Button
                        type="submit"
                        variant="outline"
                        disabled={isAnswered}
                    >
                        Cancel
                    </Button>
                </form>
            </div>
        </>
    );
}

ConnectAiApp.layout = {
    title: 'Connect an AI app',
    description: 'Choose the team it works in.',
};
