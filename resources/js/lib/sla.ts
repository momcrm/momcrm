import type { Ticket } from '@/types';

/** How close a deadline must be to turn amber, as the "Due soon" filter counts it. */
export const SLA_SOON_MINUTES = 60;

export type SlaKind = 'response' | 'resolution';

/**
 * Where one SLA deadline stands: met in time or late, still running, close
 * to its deadline, missed, or stopped because the ticket closed without a
 * reply. `minutes` is the time left, the time past, or the margin it was met by.
 */
export type SlaReading = {
    kind: SlaKind;
    dueAt: string;
    state: 'met' | 'late' | 'running' | 'soon' | 'breached' | 'stopped';
    minutes: number;
};

type Timed = Pick<
    Ticket,
    'response_due_at' | 'resolution_due_at' | 'first_responded_at' | 'closed_at'
>;

function read(
    kind: SlaKind,
    dueAt: string,
    metAt: string | null,
    isClosed: boolean,
    now: number,
): SlaReading {
    const due = Date.parse(dueAt);

    if (metAt) {
        const margin = Math.round((due - Date.parse(metAt)) / 60_000);

        return {
            kind,
            dueAt,
            state: margin >= 0 ? 'met' : 'late',
            minutes: Math.abs(margin),
        };
    }

    if (isClosed) {
        return { kind, dueAt, state: 'stopped', minutes: 0 };
    }

    const left = Math.round((due - now) / 60_000);

    return {
        kind,
        dueAt,
        state:
            left < 0
                ? 'breached'
                : left <= SLA_SOON_MINUTES
                  ? 'soon'
                  : 'running',
        minutes: Math.abs(left),
    };
}

/** A ticket's deadlines, first response first; empty when it isn't timed. */
export function readSla(
    ticket: Timed,
    isClosed: boolean,
    now: number,
): SlaReading[] {
    const readings: SlaReading[] = [];

    if (ticket.response_due_at) {
        readings.push(
            read(
                'response',
                ticket.response_due_at,
                ticket.first_responded_at,
                isClosed,
                now,
            ),
        );
    }

    if (ticket.resolution_due_at) {
        readings.push(
            read(
                'resolution',
                ticket.resolution_due_at,
                isClosed ? ticket.closed_at : null,
                isClosed,
                now,
            ),
        );
    }

    return readings;
}

/**
 * The deadline that matters most on an open ticket: the one missed longest
 * ago, or else the next to run out. Null once nothing is still running.
 */
export function nextSla(
    ticket: Timed,
    isClosed: boolean,
    now: number,
): SlaReading | null {
    const open = readSla(ticket, isClosed, now).filter((reading) =>
        ['running', 'soon', 'breached'].includes(reading.state),
    );

    return (
        open.sort((a, b) => Date.parse(a.dueAt) - Date.parse(b.dueAt))[0] ??
        null
    );
}

/** A span short enough for a chip: 45m, 3h 10m, 2d 4h. */
export function formatSpan(minutes: number): string {
    if (minutes < 60) {
        return `${minutes}m`;
    }

    if (minutes < 1440) {
        const rest = minutes % 60;

        return rest === 0
            ? `${Math.floor(minutes / 60)}h`
            : `${Math.floor(minutes / 60)}h ${rest}m`;
    }

    const hours = Math.floor((minutes % 1440) / 60);

    return hours === 0
        ? `${Math.floor(minutes / 1440)}d`
        : `${Math.floor(minutes / 1440)}d ${hours}h`;
}

/** "First response" or "Resolution". */
export function slaKindLabel(kind: SlaKind): string {
    return kind === 'response' ? 'First response' : 'Resolution';
}

/** The deadline as a day and time in the viewer's time zone. */
export function formatDeadline(dueAt: string): string {
    return new Date(dueAt).toLocaleString(undefined, {
        weekday: 'short',
        day: 'numeric',
        month: 'short',
        hour: 'numeric',
        minute: '2-digit',
    });
}
