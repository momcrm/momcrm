import { Head, router, setLayoutProps, usePoll } from '@inertiajs/react';
import { Pause, Play, Trash2 } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { ComponentProps } from 'react';
import { toast } from 'sonner';
import DeleteEmailSequenceController from '@/actions/App/EmailSequence/Controllers/DeleteEmailSequenceController';
import type { BroadcastSegment } from '@/components/broadcasts/broadcast-editor';
import { formatDateTime } from '@/components/broadcasts/broadcast-meta';
import {
    MarketingConsent,
    MissingPostalAddress,
} from '@/components/broadcasts/marketing-sender';
import ConfirmDelete from '@/components/confirm-delete';
import PageHeader from '@/components/page-header';
import { SequenceStatusBadge } from '@/components/sequences/sequence-meta';
import type {
    SequenceStep,
    SequenceSummary,
} from '@/components/sequences/sequence-meta';
import SequencePeople from '@/components/sequences/sequence-people';
import type { SequenceMember } from '@/components/sequences/sequence-people';
import SequenceSettings from '@/components/sequences/sequence-settings';
import SequenceSteps from '@/components/sequences/sequence-steps';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogTitle,
} from '@/components/ui/dialog';
import { activate, index, pause, show } from '@/routes/sequences';
import type { Paginated } from '@/types';

type Sequence = SequenceSummary & {
    reply_to: string | null;
    segment_id: string | null;
    /** When its segment was last looked at for people who joined or left. */
    checked_at: string | null;
    steps: SequenceStep[];
};

/** Where the sequence is, in a sentence. */
function story(sequence: Sequence, checkEvery: number): string {
    switch (sequence.status) {
        case 'draft':
            return 'A draft: nobody gets anything until it is turned on.';
        case 'active':
            return `On since ${formatDateTime(sequence.started_at)}. Its segment is looked at every ${checkEvery} minutes for people who joined or left.`;
        case 'paused':
            return 'Paused: nobody joins and nothing is sent. Everyone stays where they are.';
    }
}

function Figure({ label, value }: { label: string; value: number }) {
    return (
        <div className="rounded-lg border bg-card px-3.5 py-3">
            <div className="text-xs text-muted-foreground">{label}</div>
            <div className="mt-0.5 text-xl font-semibold tabular-nums">
                {value}
            </div>
        </div>
    );
}

/**
 * One sequence: its emails in order, where its people come from, and the
 * people going through it. Those who may send marketing emails write it
 * here and turn it on or pause it; everyone else only reads.
 */
export default function SequenceShow({
    sequence,
    segments,
    members,
    memberStatus,
    reportsFeedback,
    mergeFields,
    fromAddress,
    checkEvery,
    enabled,
    hasPostalAddress,
    can,
}: {
    sequence: Sequence;
    /** The segments its people could come from. */
    segments: BroadcastSegment[];
    members: Paginated<SequenceMember>;
    memberStatus: ComponentProps<typeof SequencePeople>['memberStatus'];
    /** Whether bounces and spam reports are heard of on this installation. */
    reportsFeedback: boolean;
    mergeFields: string[];
    fromAddress: string;
    /** How often, in minutes, a sequence that is on looks at its segment. */
    checkEvery: number;
    /** Whether this installation sends marketing emails at all. */
    enabled: boolean;
    /** Whether the team has the postal address its emails must show. */
    hasPostalAddress: boolean;
    can: { manage: boolean };
}) {
    setLayoutProps({
        breadcrumbs: [
            { title: 'Sequences', href: index() },
            { title: sequence.name, href: show(sequence.id) },
        ],
    });

    const [isDeleting, setIsDeleting] = useState(false);
    const [isTurningOn, setIsTurningOn] = useState(false);
    const [hasConsent, setHasConsent] = useState(false);
    const [segmentError, setSegmentError] = useState<string>();
    const isOn = sequence.status === 'active';

    // While it is on, people join and emails go out by themselves.
    const { start, stop } = usePoll(
        15000,
        { only: ['sequence', 'members'] },
        { autoStart: false },
    );

    useEffect(() => {
        if (!isOn) {
            return;
        }

        start();

        return stop;
    }, [isOn, start, stop]);

    const turn = (url: string, data: Record<string, boolean> = {}) =>
        router.post(url, data, {
            preserveScroll: true,
            onSuccess: () => setSegmentError(undefined),
            onError: (errors) => {
                setSegmentError(errors.segment_id);
                toast.error(Object.values(errors)[0] ?? 'That did not work.');
            },
            onFinish: () => setIsTurningOn(false),
        });

    return (
        <>
            <Head title={sequence.name} />

            <div className="mx-auto flex w-full max-w-6xl flex-col gap-5 p-4 md:p-6">
                <PageHeader
                    title={sequence.name}
                    description={
                        <span className="flex flex-wrap items-center gap-2">
                            <SequenceStatusBadge
                                status={sequence.status}
                                label={sequence.status_label}
                            />
                            {story(sequence, checkEvery)}
                        </span>
                    }
                    actions={
                        can.manage && (
                            <>
                                {isOn ? (
                                    <Button
                                        variant="outline"
                                        onClick={() =>
                                            turn(pause.url(sequence.id))
                                        }
                                    >
                                        <Pause />
                                        Pause
                                    </Button>
                                ) : (
                                    <Button
                                        disabled={!enabled}
                                        onClick={() => {
                                            setHasConsent(false);
                                            setIsTurningOn(true);
                                        }}
                                        data-test="turn-on-sequence-button"
                                    >
                                        <Play />
                                        {sequence.started_at
                                            ? 'Turn on again'
                                            : 'Turn on'}
                                    </Button>
                                )}
                                {!isOn && (
                                    <Button
                                        variant="ghost"
                                        size="icon"
                                        aria-label="Delete sequence"
                                        onClick={() => setIsDeleting(true)}
                                    >
                                        <Trash2 />
                                    </Button>
                                )}
                            </>
                        )
                    }
                />

                {!enabled && (
                    <p className="rounded-lg border bg-muted/40 px-3 py-2 text-sm text-muted-foreground">
                        Marketing emails are turned off on this installation, so
                        nothing is sent.
                    </p>
                )}

                {enabled && !hasPostalAddress && (
                    <MissingPostalAddress canManage={can.manage} />
                )}

                <div className="grid grid-cols-2 gap-3 sm:grid-cols-4">
                    <Figure label="Joined" value={sequence.people.total} />
                    <Figure label="Going" value={sequence.people.active} />
                    <Figure label="Finished" value={sequence.people.finished} />
                    <Figure label="Stopped" value={sequence.people.stopped} />
                </div>

                <div className="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_22rem]">
                    <SequenceSteps
                        sequenceId={sequence.id}
                        steps={sequence.steps}
                        mergeFields={mergeFields}
                        canManage={can.manage}
                        enabled={enabled}
                    />

                    {can.manage ? (
                        <SequenceSettings
                            key={sequence.id}
                            sequence={sequence}
                            segments={segments}
                            fromAddress={fromAddress}
                            segmentError={segmentError}
                        />
                    ) : (
                        <dl className="space-y-3 rounded-lg border bg-card p-4 text-sm">
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    For people in
                                </dt>
                                <dd>{sequence.segment_name ?? '—'}</dd>
                            </div>
                            <div>
                                <dt className="text-xs text-muted-foreground">
                                    Replies go to
                                </dt>
                                <dd>{sequence.reply_to ?? fromAddress}</dd>
                            </div>
                        </dl>
                    )}
                </div>

                <SequencePeople
                    sequenceId={sequence.id}
                    steps={sequence.steps.length}
                    members={members}
                    memberStatus={memberStatus}
                    showsFeedback={
                        reportsFeedback ||
                        sequence.steps.some(
                            ({ stats }) =>
                                stats.bounced > 0 || stats.complained > 0,
                        )
                    }
                    canManage={can.manage}
                />
            </div>

            <Dialog open={isTurningOn} onOpenChange={setIsTurningOn}>
                <DialogContent className="sm:max-w-md">
                    <DialogTitle>Turn on this sequence?</DialogTitle>
                    <DialogDescription>
                        Everyone in its segment who can be emailed starts, and
                        so does anyone who comes into it later.
                    </DialogDescription>
                    <DialogBody>
                        <MarketingConsent
                            id="sequence-consent"
                            checked={hasConsent}
                            onChange={setHasConsent}
                        />
                    </DialogBody>
                    <DialogFooter>
                        <Button
                            type="button"
                            variant="ghost"
                            onClick={() => setIsTurningOn(false)}
                        >
                            Cancel
                        </Button>
                        <Button
                            type="button"
                            disabled={!hasConsent}
                            onClick={() =>
                                turn(activate.url(sequence.id), {
                                    consent: hasConsent,
                                })
                            }
                            data-test="confirm-turn-on-sequence-button"
                        >
                            <Play />
                            Turn on
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>

            {isDeleting && (
                <ConfirmDelete
                    action={DeleteEmailSequenceController.form(sequence.id)}
                    title={`Delete ${sequence.name}?`}
                    description="The sequence is deleted with its emails and the record of who went through it. Emails already sent stay sent."
                    trigger={null}
                    open
                    onOpenChange={(open) => !open && setIsDeleting(false)}
                />
            )}
        </>
    );
}
