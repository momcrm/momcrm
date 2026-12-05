import { useEffect, useState } from 'react';

/**
 * The time now in milliseconds, moving on every so often so clocks on screen
 * keep counting.
 */
export function useNow(everyMs = 30_000): number {
    const [now, setNow] = useState(() => Date.now());

    useEffect(() => {
        const timer = window.setInterval(() => setNow(Date.now()), everyMs);

        return () => window.clearInterval(timer);
    }, [everyMs]);

    return now;
}
