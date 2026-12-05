import { useCallback, useMemo, useSyncExternalStore } from 'react';

export type RecordTablePrefs = {
    /** Ids of the columns shown after the first one, in order. */
    shown: string[];
    /** Widths in pixels of the columns someone has resized, by column id. */
    sizes: Record<string, number>;
    /** The figure the footer shows under each column, by column id. */
    calculations: Record<string, string>;
    show: (columnId: string) => void;
    hide: (columnId: string) => void;
    /** Puts a shown column where another one is, moving that one along. */
    moveTo: (columnId: string, targetId: string) => void;
    setSizes: (sizes: Record<string, number>) => void;
    /** Picks the figure under a column, or none. */
    setCalculation: (columnId: string, calculation: string | null) => void;
};

type Stored = {
    shown?: string[];
    sizes?: Record<string, number>;
    calculations?: Record<string, string>;
};

const listeners = new Set<() => void>();

/** The last text read for each key and what it parsed to, so reads stay stable. */
const parsed = new Map<string, { text: string | null; value: Stored }>();

function subscribe(listener: () => void): () => void {
    listeners.add(listener);
    window.addEventListener('storage', listener);

    return () => {
        listeners.delete(listener);
        window.removeEventListener('storage', listener);
    };
}

function read(storageKey: string): Stored {
    let text: string | null = null;

    try {
        text = window.localStorage.getItem(storageKey);
    } catch {
        // Private windows can refuse storage; the defaults apply.
    }

    const known = parsed.get(storageKey);

    if (known && known.text === text) {
        return known.value;
    }

    let value: Stored = {};

    try {
        const stored: unknown = JSON.parse(text ?? 'null');

        if (stored && typeof stored === 'object') {
            const { shown, sizes, calculations } = stored as Stored;

            value = {
                shown: Array.isArray(shown)
                    ? shown.filter((id) => typeof id === 'string')
                    : undefined,
                sizes: sizes && typeof sizes === 'object' ? sizes : undefined,
                calculations:
                    calculations && typeof calculations === 'object'
                        ? calculations
                        : undefined,
            };
        }
    } catch {
        // Something else wrote here; the defaults apply.
    }

    parsed.set(storageKey, { text, value });

    return value;
}

function write(storageKey: string, value: Stored): void {
    const text = JSON.stringify(value);

    parsed.set(storageKey, { text, value });

    try {
        window.localStorage.setItem(storageKey, text);
    } catch {
        // Private windows can refuse storage; the choice lasts until reload.
    }

    listeners.forEach((listener) => listener());
}

const nothingStored: Stored = {};
const noSizes: Record<string, number> = {};
const noCalculations: Record<string, string> = {};

/**
 * Which columns this browser shows in a record table, in what order and how
 * wide, and the figure under each (`defaultCalculations` until someone picks). A per-viewer convenience, so it lives in local storage; the server
 * renders the defaults and the browser swaps in its own once it takes over.
 * Columns added to the table later stay hidden until picked.
 */
export function useRecordTablePrefs(
    storageKey: string,
    defaultShown: string[],
    defaultCalculations: Record<string, string> = noCalculations,
): RecordTablePrefs {
    const stored = useSyncExternalStore(
        subscribe,
        () => read(storageKey),
        () => nothingStored,
    );
    const shown = stored.shown ?? defaultShown;
    const sizes = stored.sizes ?? noSizes;
    const calculations = stored.calculations ?? defaultCalculations;

    const update = useCallback(
        (change: (current: Required<Stored>) => Stored) => {
            const current = read(storageKey);

            write(storageKey, {
                ...current,
                ...change({
                    shown: current.shown ?? defaultShown,
                    sizes: current.sizes ?? noSizes,
                    calculations: current.calculations ?? defaultCalculations,
                }),
            });
        },
        [storageKey, defaultShown, defaultCalculations],
    );

    return useMemo(
        () => ({
            shown,
            sizes,
            calculations,
            show: (columnId) =>
                update((current) =>
                    current.shown.includes(columnId)
                        ? {}
                        : { shown: [...current.shown, columnId] },
                ),
            hide: (columnId) =>
                update((current) => ({
                    shown: current.shown.filter((id) => id !== columnId),
                })),
            moveTo: (columnId, targetId) =>
                update((current) => {
                    const to = current.shown.indexOf(targetId);

                    if (
                        columnId === targetId ||
                        to < 0 ||
                        !current.shown.includes(columnId)
                    ) {
                        return {};
                    }

                    const next = current.shown.filter((id) => id !== columnId);
                    next.splice(to, 0, columnId);

                    return { shown: next };
                }),
            setSizes: (next) => update(() => ({ sizes: next })),
            setCalculation: (columnId, calculation) =>
                update((current) => {
                    const next = { ...current.calculations };

                    if (calculation === null) {
                        delete next[columnId];
                    } else {
                        next[columnId] = calculation;
                    }

                    return { calculations: next };
                }),
        }),
        [shown, sizes, calculations, update],
    );
}
