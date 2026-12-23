import { Activity as ActivityIcon } from 'lucide-react';
import { SettingsHeader } from '@/components/settings-section';
import { Head } from '@inertiajs/react';
import { ActivityList, AuditTrail } from '@/components/activity-log';
import { index } from '@/routes/team-activity';
import type { ActivityItem, AuditLogItem, Paginated, Team } from '@/types';

export default function TeamActivity({
    team,
    activities,
    auditLogs,
}: {
    team: Team;
    activities: Paginated<ActivityItem>;
    auditLogs: Paginated<AuditLogItem>;
}) {
    return (
        <>
            <Head title="Team activity" />

            <SettingsHeader
                icon={ActivityIcon}
                title="Team activity"
                description="Who changed what in this team, and when."
            />

            <ActivityList
                activities={activities}
                description={`What members did in ${team.name}`}
            />

            <AuditTrail
                auditLogs={auditLogs}
                description={`Changes to ${team.name} and its members`}
            />
        </>
    );
}

TeamActivity.layout = {
    breadcrumbs: [
        {
            title: 'Team activity',
            href: index(),
        },
    ],
};
