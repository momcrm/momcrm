import { Head } from '@inertiajs/react';
import LinkedArticles from '@/components/articles/linked-articles';
import LinkedRecords from '@/components/custom-fields/linked-records';
import { TabHeader } from '@/components/customers/workspace-tab';
import EmptyState from '@/components/empty-state';
import { useServiceBreadcrumbs } from '@/layouts/service/layout';
import { linked } from '@/routes/services';
import type {
    AttachedArticle,
    LinkedRecordGroup,
    ServiceWorkspace,
} from '@/types';

export default function ServiceLinkedRecords({
    workspace,
    articles,
    linkedRecords,
}: {
    workspace: ServiceWorkspace;
    /** Knowledge base articles attached to the service. */
    articles: AttachedArticle[];
    linkedRecords: LinkedRecordGroup[];
}) {
    const { service } = workspace;
    useServiceBreadcrumbs(workspace, {
        title: 'Linked',
        href: linked(service.id),
    });

    return (
        <>
            <Head title={`${service.name} · Linked`} />
            <TabHeader
                title="Linked"
                description="Articles attached to this service, and the tickets, assets, contracts and other records that point at it."
            />
            <div className="flex flex-col gap-6">
                <LinkedArticles
                    target="service"
                    recordId={service.id}
                    articles={articles}
                    canEdit={Boolean(workspace.can.update)}
                    reload={['articles', 'workspace']}
                />

                {linkedRecords.length > 0 ? (
                    <LinkedRecords groups={linkedRecords} />
                ) : (
                    <EmptyState
                        title="No records link here yet"
                        description="Add a field that links to services, such as a ticket's Service, under Settings → Objects."
                    />
                )}
            </div>
        </>
    );
}
