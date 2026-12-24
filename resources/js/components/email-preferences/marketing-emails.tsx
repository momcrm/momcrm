import { router, useHttp } from '@inertiajs/react';
import { ChevronDown, Link2, MailCheck, MailX } from 'lucide-react';
import { toast } from 'sonner';
import SoftBadge from '@/components/soft-badge';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { timeAgo } from '@/lib/format';
import { cn } from '@/lib/utils';

export type MarketingStatus = 'subscribed' | 'unsubscribed';

export type MarketingSource = 'person' | 'staff' | 'bounce' | 'complaint';

/**
 * What the person behind a lead's or a contact's email address said about
 * the team's marketing emails. It belongs to the address, so every record
 * with that address shares it.
 */
export type EmailPreference = {
    /** Null while they have said nothing either way. */
    status: MarketingStatus | null;
    /** Who set it, or what the mail service reported that did. */
    source: MarketingSource | null;
    changed_at: string | null;
    /** They unsubscribed themselves or reported spam, so only they can subscribe again. */
    locked: boolean;
};

const LABELS: Record<MarketingStatus, string> = {
    subscribed: 'Subscribed',
    unsubscribed: 'Unsubscribed',
};

/** How a status came about, as it reads after the status. */
const SOURCES: Record<MarketingSource, string> = {
    person: 'by them',
    staff: 'by your team',
    bounce: 'because an email bounced',
    complaint: 'because they reported an email as spam',
};

/** What a list can be narrowed to by marketing emails. */
export const MARKETING_FILTER_CHOICES = [
    { value: 'subscribed', label: LABELS.subscribed },
    { value: 'unsubscribed', label: LABELS.unsubscribed },
    { value: 'none', label: 'Nothing said' },
];

/**
 * Subscribed or Unsubscribed as a badge; nothing while nothing was said.
 */
export function MarketingStatusBadge({
    status,
}: {
    status: MarketingStatus | null;
}) {
    return status ? (
        <SoftBadge tone={status === 'subscribed' ? 'success' : 'warning'}>
            {LABELS[status]}
        </SoftBadge>
    ) : null;
}

/**
 * Copies the link once the server has made it. The clipboard is handed the
 * pending link straight away where the browser takes one, since some only
 * allow copying while the click is still being handled.
 */
async function copyWhenReady(link: Promise<string>): Promise<void> {
    if (typeof ClipboardItem === 'undefined') {
        await navigator.clipboard.writeText(await link);

        return;
    }

    await navigator.clipboard.write([
        new ClipboardItem({
            'text/plain': link.then(
                (text) => new Blob([text], { type: 'text/plain' }),
            ),
        }),
    ]);
}

/**
 * Whether a lead or a contact gets marketing emails, with a menu to
 * subscribe or unsubscribe them and to copy the link to their own
 * preferences page. Those who may not change the record only see the status.
 */
export default function MarketingEmails({
    preference,
    hasEmail,
    canUpdate,
    updateUrl,
    linkUrl,
    only,
    className,
}: {
    preference: EmailPreference;
    /** Preferences are kept by address, so a record without one has none. */
    hasEmail: boolean;
    canUpdate: boolean;
    /** Where the status is saved. */
    updateUrl: string;
    /** Where the link to their preferences page is asked for. */
    linkUrl: string;
    /** The props to reload after a change; everything when left out. */
    only?: string[];
    /** Classes for the row it sits in, such as its height and padding. */
    className?: string;
}) {
    const http = useHttp<Record<string, never>, { url: string }>();
    const status = (
        <span className="flex min-w-0 items-center gap-2">
            {preference.status ? (
                <MarketingStatusBadge status={preference.status} />
            ) : (
                <span className="text-subtle-foreground">Nothing said</span>
            )}
        </span>
    );

    if (!hasEmail) {
        return (
            <span
                className={cn(
                    'flex h-8 items-center px-2 text-subtle-foreground',
                    className,
                )}
            >
                No email address
            </span>
        );
    }

    if (!canUpdate) {
        return (
            <span className={cn('flex h-8 items-center px-2', className)}>
                {status}
            </span>
        );
    }

    const set = (next: MarketingStatus) =>
        router.put(
            updateUrl,
            { status: next },
            {
                only,
                preserveScroll: true,
                preserveState: true,
                onError: (errors) => {
                    const message = Object.values(errors)[0];

                    if (message) {
                        toast.error(message);
                    }
                },
            },
        );

    const copyLink = () =>
        copyWhenReady(http.post(linkUrl).then((response) => response.url))
            .then(() => toast.success('Preferences link copied.'))
            .catch(() => toast.error("Couldn't copy the preferences link."));

    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                className={cn(
                    'flex h-8 w-full min-w-0 items-center justify-between gap-2 rounded-md px-2 outline-none hover:bg-accent/60 focus-visible:ring-2 focus-visible:ring-ring data-[state=open]:bg-accent/60',
                    className,
                )}
            >
                {status}
                <ChevronDown className="size-3.5 shrink-0 text-subtle-foreground" />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-64">
                {preference.status && (
                    <>
                        <p className="px-2 py-1.5 text-xs text-muted-foreground">
                            {LABELS[preference.status]}{' '}
                            {SOURCES[preference.source ?? 'staff']}
                            {preference.changed_at &&
                                ` · ${timeAgo(preference.changed_at)}`}
                            {preference.locked &&
                                '. Only they can subscribe again, from their preferences link.'}
                        </p>
                        <DropdownMenuSeparator />
                    </>
                )}
                {preference.status !== 'subscribed' && (
                    <DropdownMenuItem
                        disabled={preference.locked}
                        onSelect={() => set('subscribed')}
                    >
                        <MailCheck />
                        Subscribe
                    </DropdownMenuItem>
                )}
                {preference.status !== 'unsubscribed' && (
                    <DropdownMenuItem onSelect={() => set('unsubscribed')}>
                        <MailX />
                        Unsubscribe
                    </DropdownMenuItem>
                )}
                <DropdownMenuSeparator />
                <DropdownMenuItem onSelect={() => void copyLink()}>
                    <Link2 />
                    Copy preferences link
                </DropdownMenuItem>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
