const relativeFormatter = new Intl.RelativeTimeFormat(undefined, {
    numeric: 'auto',
});

const steps: [Intl.RelativeTimeFormatUnit, number][] = [
    ['year', 31_536_000],
    ['month', 2_592_000],
    ['week', 604_800],
    ['day', 86_400],
    ['hour', 3_600],
    ['minute', 60],
];

/**
 * "3 minutes ago", "yesterday", "last week" for an ISO timestamp.
 */
export function timeAgo(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const seconds = Math.round((new Date(iso).getTime() - Date.now()) / 1000);

    for (const [unit, size] of steps) {
        if (Math.abs(seconds) >= size) {
            return relativeFormatter.format(Math.round(seconds / size), unit);
        }
    }

    return 'just now';
}

const clockFormatter = new Intl.DateTimeFormat(undefined, {
    hour: 'numeric',
    minute: '2-digit',
});

const dayFormatter = new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'short',
});

const dayAndYearFormatter = new Intl.DateTimeFormat(undefined, {
    day: 'numeric',
    month: 'short',
    year: 'numeric',
});

/**
 * When something was sent, as a mail list shows it: the time for today,
 * "Yesterday", or else the date, with its year when that isn't this one.
 */
export function sentAt(iso: string | null): string {
    if (!iso) {
        return '';
    }

    const date = new Date(iso);
    const now = new Date();
    const yesterday = new Date(now);
    yesterday.setDate(now.getDate() - 1);

    if (date.toDateString() === now.toDateString()) {
        return clockFormatter.format(date);
    }

    if (date.toDateString() === yesterday.toDateString()) {
        return relativeFormatter
            .format(-1, 'day')
            .replace(/^./, (letter) => letter.toUpperCase());
    }

    return (
        date.getFullYear() === now.getFullYear()
            ? dayFormatter
            : dayAndYearFormatter
    ).format(date);
}

/**
 * A file size such as "820 KB" or "4.2 MB".
 */
export function formatBytes(bytes: number): string {
    if (bytes < 1024) {
        return `${bytes} B`;
    }

    const units = ['KB', 'MB', 'GB'];
    let size = bytes / 1024;
    let unit = 0;

    while (size >= 1024 && unit < units.length - 1) {
        size /= 1024;
        unit++;
    }

    return `${size < 10 ? size.toFixed(1) : Math.round(size)} ${units[unit]}`;
}
