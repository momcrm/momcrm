import { useHttp } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import { Spinner } from '@/components/ui/spinner';
import { cn } from '@/lib/utils';

type Preview = { subject: string; html: string };

/**
 * A marketing email as it will look, with a made-up person's details in
 * its merge fields. It asks the address given, which draws it. Given a
 * subject and body it shows those, a moment after they stop changing, so
 * an email is seen as it is written; without them the address shows what
 * is saved.
 *
 * The email is drawn in a frame of its own that runs nothing and can reach
 * nothing of the app's: it is the team's own writing, but it is shown as
 * any email is.
 */
export default function BroadcastPreview({
    url,
    subject,
    body,
    className,
}: {
    /** Where the email is drawn: a broadcast's or a sequence's preview. */
    url: string;
    /** What is being written; the saved subject and body when left out. */
    subject?: string;
    body?: string;
    className?: string;
}) {
    const [shown, setShown] = useState<Preview | null>(null);
    const [failed, setFailed] = useState(false);
    const http = useHttp<Record<string, string>, Preview>({});

    useEffect(() => {
        const timer = setTimeout(
            () => {
                http.transform(() => ({
                    ...(subject === undefined ? {} : { subject }),
                    ...(body === undefined ? {} : { body }),
                }));

                void http
                    .post(url)
                    .then((response) => {
                        setShown(response);
                        setFailed(false);
                    })
                    .catch(() => setFailed(true));
            },
            shown === null ? 0 : 600,
        );

        return () => {
            clearTimeout(timer);
            http.cancel();
        };
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [url, subject, body]);

    return (
        <div
            className={cn(
                'flex min-h-0 flex-col overflow-hidden rounded-lg border bg-card',
                className,
            )}
        >
            <div className="flex items-center gap-2 border-b px-3 py-2 text-sm">
                <span className="shrink-0 text-muted-foreground">Subject</span>
                <span className="min-w-0 flex-1 truncate font-medium">
                    {shown?.subject || '—'}
                </span>
                {http.processing && (
                    <Spinner className="size-3.5 text-muted-foreground" />
                )}
            </div>
            {failed && shown === null ? (
                <p className="p-4 text-sm text-muted-foreground">
                    The preview could not be drawn.
                </p>
            ) : (
                <iframe
                    title="Email preview"
                    sandbox=""
                    srcDoc={shown?.html ?? ''}
                    className="min-h-[32rem] w-full flex-1 bg-white"
                />
            )}
        </div>
    );
}
