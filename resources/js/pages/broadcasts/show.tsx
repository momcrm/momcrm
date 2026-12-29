import { Head, router, setLayoutProps } from '@inertiajs/react';
import { Ban, Copy, Eye, Trash2, Undo2 } from 'lucide-react';
import { useState } from 'react';
import type { ComponentProps } from 'react';
import DeleteEmailBroadcastController from '@/actions/App/EmailBroadcast/Controllers/DeleteEmailBroadcastController';
import BroadcastEditor from '@/components/broadcasts/broadcast-editor';
import type { BroadcastSegment } from '@/components/broadcasts/broadcast-editor';
import {
    BroadcastStatusBadge,
    broadcastTitle,
    formatDateTime,
} from '@/components/broadcasts/broadcast-meta';
import type { BroadcastSummary } from '@/components/broadcasts/broadcast-meta';
import BroadcastPreview from '@/components/broadcasts/broadcast-preview';
import BroadcastResults from '@/components/broadcasts/broadcast-results';
import type { BroadcastRecipient } from '@/components/broadcasts/broadcast-results';
import { MissingPostalAddress } from '@/components/broadcasts/marketing-sender';
import ConfirmDelete from '@/components/confirm-delete';
import PageHeader from '@/components/page-header';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogTitle,
} from '@/components/ui/dialog';
import { cancel, index, preview, show, store } from '@/routes/broadcasts';
import type { Paginated } from '@/types';

type Broadcast = BroadcastSummary & {
    body: string;
    reply_to: string | null;
    segment_id: string | null;
    started_at: string | null;
};

/** Where the broadcast is, in a sentence. */
function story(broadcast: Broadcast): string {
    const to = broadcast.segment_name ? ` to ${broadcast.segment_name}` : '';

    switch (broadcast.status) {
        case 'draft':
            return 'A draft: nothing has been sent.';
        case 'scheduled':
            return `Starts going out${to}, ${formatDateTime(broadcast.scheduled_at)}.`;
        case 'sending':
            return `Going out${to} since ${formatDateTime(broadcast.started_at)}.`;
        case 'sent':
            return `Sent${to}, ${formatDateTime(broadcast.finished_at)}.`;
        case 'cancelled':
            return `Stopped part-way${to}, ${formatDateTime(broadcast.finished_at)}.`;
    }
}

/**
 * One broadcast. A draft is written here and sent from here; a scheduled
 * one waits here and can be called back; and once it has begun going out
 * the page shows how it went. Those who may not send broadcasts only read.
 */
export default function BroadcastShow({
    broadcast,
    segments,
    recipients,
    recipientStatus,
    reportsFeedback,
    mergeFields,
    fromAddress,
    enabled,
    hasPostalAddress,
    can,
}: {
    broadcast: Broadcast;
    /** The segments it could go to; empty once sending has begun. */
    segments: BroadcastSegment[];
    /** The people it went to; null until sending has begun. */
    recipients: Paginated<BroadcastRecipient> | null;
    recipientStatus: ComponentProps<typeof BroadcastResults>['recipientStatus'];
    /** Whether bounces and spam reports are heard of on this installation. */
    reportsFeedback: boolean;
    mergeFields: string[];
    fromAddress: string;
    /** Whether this installation sends broadcasts at all. */
    enabled: boolean;
    /** Whether the team has the postal address its emails must show. */
    hasPostalAddress: boolean;
    can: { manage: boolean };
}) {
    const title = broadcastTitle(broadcast.subject);

    setLayoutProps({
        breadcrumbs: [
            { title: 'Broadcasts', href: index() },
            { title, href: show(broadcast.id) },
        ],
    });

    const [isDeleting, setIsDeleting] = useState(false);
    const [isViewing, setIsViewing] = useState(false);
    const isWriting = broadcast.status === 'draft' && can.manage;
    const hasBegun = recipients !== null;

    return (
        <>
            <Head title={title} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={title}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            <BroadcastStatusBadge
                                status={broadcast.status}
                                label={broadcast.status_label}
                            />
                            {story(broadcast)}
                        </span>
                    }
                    actions={
                        <>
                            {hasBegun && (
                                <Button
                                    variant="outline"
                                    onClick={() => setIsViewing(true)}
                                >
                                    <Eye />
                                    View email
                                </Button>
                            )}
                            {can.manage && broadcast.status === 'scheduled' && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.post(
                                            cancel.url(broadcast.id),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Undo2 />
                                    Back to draft
                                </Button>
                            )}
                            {can.manage && broadcast.status === 'sending' && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.post(
                                            cancel.url(broadcast.id),
                                            {},
                                            { preserveScroll: true },
                                        )
                                    }
                                >
                                    <Ban />
                                    Stop sending
                                </Button>
                            )}
                            {can.manage && hasBegun && enabled && (
                                <Button
                                    variant="outline"
                                    onClick={() =>
                                        router.post(store.url(), {
                                            copy: broadcast.id,
                                        })
                                    }
                                >
                                    <Copy />
                                    Use again
                                </Button>
                            )}
                            {can.manage && broadcast.status !== 'sending' && (
                                <Button
                                    variant="ghost"
                                    size="icon"
                                    aria-label="Delete broadcast"
                                    onClick={() => setIsDeleting(true)}
                                >
                                    <Trash2 />
                                </Button>
                            )}
                        </>
                    }
                />

                {!enabled && (
                    <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
                        Broadcasts are turned off on this installation, so
                        nothing can be sent.
                    </p>
                )}

                {enabled &&
                    !hasPostalAddress &&
                    ['draft', 'scheduled', 'sending'].includes(
                        broadcast.status,
                    ) && <MissingPostalAddress canManage={can.manage} />}

                {isWriting && (
                    <BroadcastEditor
                        key={broadcast.id}
                        broadcast={broadcast}
                        segments={segments}
                        mergeFields={mergeFields}
                        fromAddress={fromAddress}
                        enabled={enabled}
                    />
                )}

                {!isWriting && !hasBegun && (
                    <BroadcastPreview
                        url={preview.url(broadcast.id)}
                        className="mx-auto w-full max-w-2xl"
                    />
                )}

                {hasBegun && (
                    <BroadcastResults
                        broadcastId={broadcast.id}
                        stats={broadcast.stats}
                        recipients={recipients}
                        recipientStatus={recipientStatus}
                        isGoingOut={broadcast.status === 'sending'}
                        finishedAt={broadcast.finished_at}
                        reportsFeedback={reportsFeedback}
                    />
                )}
            </div>

            <Dialog open={isViewing} onOpenChange={setIsViewing}>
                <DialogContent className="max-h-[90vh] sm:max-w-2xl">
                    <DialogTitle>The email</DialogTitle>
                    <DialogDescription>
                        As it went out, with a made-up person&apos;s details
                        where each recipient&apos;s own were.
                    </DialogDescription>
                    {isViewing && (
                        <BroadcastPreview url={preview.url(broadcast.id)} />
                    )}
                </DialogContent>
            </Dialog>

            {isDeleting && (
                <ConfirmDelete
                    action={DeleteEmailBroadcastController.form(broadcast.id)}
                    title={`Delete ${title}?`}
                    description="The broadcast is deleted with the record of who it went to and who opened it. Emails already sent stay sent."
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setIsDeleting(false)}
                />
            )}
        </>
    );
}
