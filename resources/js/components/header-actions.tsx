import { createContext, useContext, useState } from 'react';
import type { PropsWithChildren, ReactNode } from 'react';
import { createPortal } from 'react-dom';

type Slot = {
    element: HTMLElement | null;
    setElement: (element: HTMLElement | null) => void;
};

const HeaderActionsContext = createContext<Slot>({
    element: null,
    setElement: () => {},
});

/**
 * Lets a page put its main action in the bar above it. The layout wraps
 * itself in this, the bar renders `HeaderActionsSlot`, and the page renders
 * `HeaderActions` around its button.
 */
export function HeaderActionsProvider({ children }: PropsWithChildren) {
    const [element, setElement] = useState<HTMLElement | null>(null);

    return (
        <HeaderActionsContext value={{ element, setElement }}>
            {children}
        </HeaderActionsContext>
    );
}

/**
 * Where a page's actions appear in the bar. Takes no room when the page has
 * none.
 */
export function HeaderActionsSlot() {
    const { setElement } = useContext(HeaderActionsContext);

    return (
        <div
            ref={setElement}
            className="flex shrink-0 items-center gap-2 empty:hidden"
        />
    );
}

/**
 * A page's main action, shown in the bar above the page rather than in it.
 */
export function HeaderActions({ children }: { children: ReactNode }) {
    const { element } = useContext(HeaderActionsContext);

    return element ? createPortal(children, element) : null;
}
