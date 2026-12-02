import { router } from '@inertiajs/react';
import { useEffect } from 'react';
import { toUrl } from '@/lib/utils';
import { shortcutDestinations } from '@/lib/workspace-navigation';

const SEQUENCE_TIMEOUT_MS = 1000;

function isTyping(target: EventTarget | null): boolean {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    return (
        target.isContentEditable ||
        ['INPUT', 'TEXTAREA', 'SELECT'].includes(target.tagName)
    );
}

/**
 * Whether a dialog, sheet, menu or select list is open, so a plain key
 * belongs to it and must not open the palette or leave the page.
 */
function isOverlayOpen(): boolean {
    return (
        document.querySelector(
            '[role="dialog"], [role="alertdialog"], [role="menu"], [role="listbox"]',
        ) !== null
    );
}

/**
 * App-wide keyboard shortcuts: ⌘K / Ctrl+K toggles the command palette from
 * anywhere, even while typing; "/" opens it, "?" lists every shortcut, and
 * "G" followed by a letter jumps to a page (G then T opens tickets). "/", "?"
 * and "G" don't fire while typing in a field or while a dialog or menu is open.
 */
export function useShortcuts({
    onOpenPalette,
    onTogglePalette,
    onOpenShortcuts,
}: {
    onOpenPalette: () => void;
    onTogglePalette: () => void;
    onOpenShortcuts: () => void;
}): void {
    useEffect(() => {
        let awaitingDestination = false;
        let sequenceTimeout: ReturnType<typeof setTimeout> | undefined;

        const handleKeyDown = (event: KeyboardEvent) => {
            if (
                event.key.toLowerCase() === 'k' &&
                (event.metaKey || event.ctrlKey)
            ) {
                event.preventDefault();
                onTogglePalette();

                return;
            }

            if (
                event.metaKey ||
                event.ctrlKey ||
                event.altKey ||
                isTyping(event.target) ||
                isOverlayOpen()
            ) {
                awaitingDestination = false;
                clearTimeout(sequenceTimeout);

                return;
            }

            if (event.key === '?' || (event.key === '/' && event.shiftKey)) {
                event.preventDefault();
                awaitingDestination = false;
                clearTimeout(sequenceTimeout);
                onOpenShortcuts();

                return;
            }

            if (event.key === '/') {
                event.preventDefault();
                awaitingDestination = false;
                clearTimeout(sequenceTimeout);
                onOpenPalette();

                return;
            }

            const key = event.key.toLowerCase();

            if (awaitingDestination) {
                awaitingDestination = false;
                clearTimeout(sequenceTimeout);

                const destination = shortcutDestinations().find(
                    (item) => item.shortcut === key,
                );

                if (destination) {
                    event.preventDefault();
                    router.visit(toUrl(destination.href));
                }

                return;
            }

            if (key === 'g') {
                awaitingDestination = true;
                sequenceTimeout = setTimeout(() => {
                    awaitingDestination = false;
                }, SEQUENCE_TIMEOUT_MS);
            }
        };

        window.addEventListener('keydown', handleKeyDown);

        return () => {
            window.removeEventListener('keydown', handleKeyDown);
            clearTimeout(sequenceTimeout);
        };
    }, [onOpenPalette, onTogglePalette, onOpenShortcuts]);
}
