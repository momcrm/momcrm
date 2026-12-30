import { router } from '@inertiajs/react';
import { useCallback } from 'react';
import { toast } from 'sonner';
import { visitWithQuery } from '@/lib/query';
import { toggle as toggleFavorite } from '@/routes/favorites';
import { archive, move, patch } from '@/routes/tickets';
import { store as storeSubtask } from '@/routes/tickets/subtasks';

/**
 * The props a page hosting ticket views reloads after a change. The inbox
 * holds its open ticket as `selected`.
 */
const RELOAD = [
    'tickets',
    'drawer',
    'favoriteTicketIds',
    'sidebarCounts',
    'selected',
    'notifications',
    'openDeal',
];

const showFirstError = (errors: Record<string, string>) => {
    const message = Object.values(errors)[0];

    if (message) {
        toast.error(message);
    }
};

/**
 * Opening the drawer and changing tickets in place from any ticket view.
 */
export function useTicketActions() {
    const openTicket = useCallback((id: string) => {
        visitWithQuery({ ticket: id }, { only: ['drawer'], keepPage: true });
    }, []);

    const closeTicket = useCallback(() => {
        visitWithQuery({ ticket: null }, { only: ['drawer'], keepPage: true });
    }, []);

    const updateTicket = useCallback(
        (id: string, fields: Record<string, unknown>) => {
            router.patch(patch.url(id), fields as never, {
                only: RELOAD,
                preserveScroll: true,
                preserveState: true,
                onError: showFirstError,
            });
        },
        [],
    );

    const moveTicket = useCallback(
        (id: string, statusId: string, position: number) => {
            router.put(
                move.url(id),
                { status_id: statusId, position },
                {
                    only: RELOAD,
                    preserveScroll: true,
                    preserveState: true,
                    onError: showFirstError,
                },
            );
        },
        [],
    );

    /**
     * Anything that visits another page afterwards belongs in `onArchived`:
     * a visit started while this one is in flight would cancel it.
     */
    const archiveTicket = useCallback((id: string, onArchived?: () => void) => {
        router.post(
            archive.url(id),
            {},
            {
                only: RELOAD,
                preserveScroll: true,
                preserveState: true,
                onSuccess: onArchived,
            },
        );
    }, []);

    const addSubtask = useCallback((parentId: string, title: string) => {
        router.post(
            storeSubtask.url(parentId),
            { title },
            {
                only: RELOAD,
                preserveScroll: true,
                preserveState: true,
                onError: showFirstError,
            },
        );
    }, []);

    const toggleStar = useCallback((id: string) => {
        router.post(
            toggleFavorite.url(),
            { favoritable_type: 'ticket', favoritable_id: id },
            { only: RELOAD, preserveScroll: true, preserveState: true },
        );
    }, []);

    return {
        openTicket,
        closeTicket,
        updateTicket,
        moveTicket,
        archiveTicket,
        addSubtask,
        toggleStar,
    };
}
