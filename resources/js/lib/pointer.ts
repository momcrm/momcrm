import type { PointerEvent as ReactPointerEvent } from 'react';

/**
 * Follows the pointer until it is released, calling `onMove` at most once a
 * frame with how far it has travelled since `event`, then `onEnd`. The page
 * shows `cursor` and can't be text-selected meanwhile.
 */
export function trackPointer(
    event: ReactPointerEvent,
    cursor: string,
    onMove: (dx: number, dy: number) => void,
    onEnd?: () => void,
): void {
    const startX = event.clientX;
    const startY = event.clientY;
    const previousCursor = document.body.style.cursor;
    const previousSelect = document.body.style.userSelect;

    document.body.style.cursor = cursor;
    document.body.style.userSelect = 'none';

    let frame = 0;
    let latest: PointerEvent | null = null;

    const move = (moveEvent: PointerEvent) => {
        latest = moveEvent;

        if (frame === 0) {
            frame = requestAnimationFrame(() => {
                frame = 0;

                if (latest) {
                    onMove(latest.clientX - startX, latest.clientY - startY);
                }
            });
        }
    };
    const stop = () => {
        cancelAnimationFrame(frame);

        if (latest) {
            onMove(latest.clientX - startX, latest.clientY - startY);
        }

        document.body.style.cursor = previousCursor;
        document.body.style.userSelect = previousSelect;
        window.removeEventListener('pointermove', move);
        window.removeEventListener('pointerup', stop);
        window.removeEventListener('pointercancel', stop);
        onEnd?.();
    };

    window.addEventListener('pointermove', move);
    window.addEventListener('pointerup', stop);
    window.addEventListener('pointercancel', stop);
}
