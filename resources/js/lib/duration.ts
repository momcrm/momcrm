/**
 * Reads a time as people type it: "1h 15m", "1h", "45m", "1:15" or "1.25"
 * (a plain number is hours). Null when it can't be read.
 */
export function parseDuration(text: string): number | null {
    const value = text.trim().toLowerCase().replace(',', '.');

    if (value === '') {
        return null;
    }

    const clock = /^(\d+):([0-5]\d)$/.exec(value);

    if (clock) {
        return Number(clock[1]) * 60 + Number(clock[2]);
    }

    if (/^\d*\.?\d+$/.test(value)) {
        return Math.round(Number(value) * 60);
    }

    const parts =
        /^(?:(\d*\.?\d+)\s*h(?:ours?|rs?)?)?\s*(?:(\d+)\s*m(?:in(?:ute)?s?)?)?$/.exec(
            value,
        );

    if (!parts || (parts[1] === undefined && parts[2] === undefined)) {
        return null;
    }

    return Math.round(Number(parts[1] ?? 0) * 60) + Number(parts[2] ?? 0);
}

/** Minutes as people say them: 75 → "1h 15m", 120 → "2h", 45 → "45m". */
export function formatDuration(minutes: number): string {
    const hours = Math.floor(minutes / 60);
    const rest = minutes % 60;

    if (hours === 0) {
        return `${rest}m`;
    }

    return rest === 0 ? `${hours}h` : `${hours}h ${rest}m`;
}
