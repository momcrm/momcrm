import { Activity, Check, Mail } from 'lucide-react';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import UpdateTeamController from '@/actions/App/Team/Controllers/UpdateTeamController';
import AiAppsAccessForm from '@/components/ai-apps-access-form';
import DeleteTeamInvitationController from '@/actions/App/TeamInvitation/Controllers/DeleteTeamInvitationController';
import StoreTeamInvitationController from '@/actions/App/TeamInvitation/Controllers/StoreTeamInvitationController';
import TeamLogoForm from '@/components/team-logo-form';
import InviteForm from '@/components/invite-form';
import { roleLabels } from '@/components/members/member-meta';
import type { Role } from '@/components/members/member-meta';
import {
    SettingsHeader,
    SettingsRow,
    SettingsSection,
} from '@/components/settings-section';
import SoftBadge from '@/components/soft-badge';
import SecretConfirmationForm from '@/components/secret-confirmation-form';
import type { SecretConfirmation } from '@/components/secret-confirmation-form';
import StatusPill from '@/components/status-pill';
import { SubmitButton } from '@/components/submit-button';
import { AssigneeAvatar, nameHue } from '@/components/tickets/ticket-meta';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useInitials } from '@/hooks/use-initials';
import { hueStyle } from '@/lib/colors';
import { edit } from '@/routes/team';
import { index as teamActivityIndex } from '@/routes/team-activity';
import type { Team as TeamType } from '@/types';

type Member = {
    id: string;
    name: string;
    email: string;
    role: Role;
};

type Invitation = {
    id: string;
    email: string;
    role: 'admin' | 'member';
    expires_at: string;
};

const roleTones = {
    owner: 'primary',
    admin: 'info',
    member: 'neutral',
} as const;

function count(total: number, noun: string): string {
    return `${total} ${noun}${total === 1 ? '' : 's'}`;
}

export default function Team({
    team,
    logoUrl,
    canUpdateTeam,
    canInvite,
    allowsAiApps,
    secretConfirmation,
    members,
    invitations,
}: {
    team: TeamType;
    /** Where the team's logo is, or null when it has none. */
    logoUrl: string | null;
    canUpdateTeam: boolean;
    canInvite: boolean;
    allowsAiApps: boolean;
    secretConfirmation: SecretConfirmation;
    members: Member[];
    invitations: Invitation[];
}) {
    const { auth } = usePage().props;
    const getInitials = useInitials();

    return (
        <>
            <Head title="Team settings" />

            <SettingsHeader
                tile={
                    <span
                        aria-hidden
                        className="flex size-12 shrink-0 items-center justify-center rounded-xl hue-soft text-base font-semibold"
                        style={hueStyle(nameHue(team.name))}
                    >
                        {getInitials(team.name)}
                    </span>
                }
                title={
                    <>
                        <span className="sr-only">Team settings: </span>
                        {team.name}
                    </>
                }
                description={
                    <>
                        {count(members.length, 'member')}
                        {invitations.length > 0 &&
                            ` · ${count(invitations.length, 'pending invitation')}`}
                    </>
                }
                action={
                    canUpdateTeam && (
                        <Button variant="outline" asChild>
                            <Link href={teamActivityIndex()} prefetch>
                                <Activity />
                                View team activity
                            </Link>
                        </Button>
                    )
                }
            />

            <SettingsSection
                title="Your team"
                description={
                    canUpdateTeam
                        ? 'Everyone in a team shares the same companies, contacts and tickets.'
                        : 'Only the team owner can change these settings.'
                }
            >
                <Form
                    {...UpdateTeamController.form()}
                    options={{ preserveScroll: true }}
                >
                    {({ processing, errors }) => (
                        <SettingsRow
                            label="Team name"
                            htmlFor="name"
                            description={
                                canUpdateTeam &&
                                'Most people use their company name. You can change it any time.'
                            }
                            error={errors.name}
                        >
                            <div className="flex items-center gap-2">
                                <Input
                                    id="name"
                                    className="min-w-0 flex-1"
                                    defaultValue={team.name}
                                    name="name"
                                    required
                                    disabled={!canUpdateTeam}
                                    placeholder="Team name"
                                />
                                {canUpdateTeam && (
                                    <SubmitButton
                                        icon={Check}
                                        processing={processing}
                                        data-test="update-team-button"
                                    >
                                        Save
                                    </SubmitButton>
                                )}
                            </div>
                        </SettingsRow>
                    )}
                </Form>
                <TeamLogoForm
                    teamName={team.name}
                    logoUrl={logoUrl}
                    canUpdate={canUpdateTeam}
                />
                <SecretConfirmationForm
                    secretConfirmation={secretConfirmation}
                    canUpdate={canUpdateTeam}
                />
                <AiAppsAccessForm
                    allowsAiApps={allowsAiApps}
                    canUpdate={canUpdateTeam}
                />
            </SettingsSection>

            <SettingsSection
                title="Members"
                description="People who can see this team's companies and tickets."
            >
                <ul className="divide-y">
                    {members.map((member) => (
                        <li
                            key={member.id}
                            className="flex items-center gap-3 px-4 py-3"
                        >
                            <AssigneeAvatar
                                name={member.name}
                                className="size-8 text-[11px]"
                            />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {member.name}
                                    {member.id === auth.user.id && (
                                        <span className="font-normal text-muted-foreground">
                                            {' '}
                                            (you)
                                        </span>
                                    )}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {member.email}
                                </p>
                            </div>
                            <SoftBadge tone={roleTones[member.role]}>
                                {roleLabels[member.role]}
                            </SoftBadge>
                        </li>
                    ))}

                    {invitations.map((invitation) => (
                        <li
                            key={invitation.id}
                            className="flex items-center gap-3 px-4 py-3"
                        >
                            <span
                                aria-hidden
                                className="flex size-8 shrink-0 items-center justify-center rounded-full border border-dashed border-border-strong text-subtle-foreground"
                            >
                                <Mail className="size-3.5" />
                            </span>
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {invitation.email}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    Invited as {roleLabels[invitation.role]} ·
                                    expires{' '}
                                    {new Intl.DateTimeFormat(undefined, {
                                        dateStyle: 'medium',
                                    }).format(new Date(invitation.expires_at))}
                                </p>
                            </div>
                            <Form
                                {...DeleteTeamInvitationController.form(
                                    invitation.id,
                                )}
                                options={{ preserveScroll: true }}
                            >
                                {({ processing }) => (
                                    <Button
                                        type="submit"
                                        variant="ghost"
                                        size="sm"
                                        disabled={processing}
                                        aria-label={`Revoke the invitation for ${invitation.email}`}
                                    >
                                        Revoke
                                    </Button>
                                )}
                            </Form>
                            <StatusPill
                                tone="warning"
                                className="hidden sm:inline-flex"
                            >
                                Invited
                            </StatusPill>
                        </li>
                    ))}
                </ul>
            </SettingsSection>

            {canInvite && (
                <SettingsSection
                    title="Invite people"
                    description="They'll get an email with a link to join. Invitations expire after 7 days."
                >
                    <InviteForm
                        action={StoreTeamInvitationController.form()}
                        canInviteAdmins={canUpdateTeam}
                    />
                </SettingsSection>
            )}
        </>
    );
}

Team.layout = {
    breadcrumbs: [
        {
            title: 'Team settings',
            href: edit(),
        },
    ],
};
