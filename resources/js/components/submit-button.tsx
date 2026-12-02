import type { LucideIcon } from 'lucide-react';
import { useEffect, useRef, useSyncExternalStore } from 'react';
import type { ComponentProps } from 'react';
import { Button } from '@/components/ui/button';
import { Spinner } from '@/components/ui/spinner';

const subscribeToNothing = () => () => {};

/**
 * Whether the keyboard has a ⌘ key. The server can't know, so it draws ⌘
 * and the browser corrects it once the page is live.
 */
function useIsMac(): boolean {
    return useSyncExternalStore(
        subscribeToNothing,
        () => /Mac|iP(hone|ad)/.test(navigator.platform),
        () => true,
    );
}

/**
 * The button that submits a form: an icon, what it does, and the ⌘↵
 * (Ctrl ↵ off a Mac) that presses it from any field of the form. While
 * the form is being sent, a spinner takes the icon's place and the button
 * is off. The keys are hidden where there is no keyboard to press them on.
 */
export function SubmitButton({
    icon: Icon,
    processing = false,
    disabled,
    children,
    ...props
}: Omit<ComponentProps<typeof Button>, 'type' | 'asChild'> & {
    icon?: LucideIcon;
    processing?: boolean;
}) {
    const button = useRef<HTMLButtonElement>(null);
    const isMac = useIsMac();

    useEffect(() => {
        const element = button.current;
        const form = element?.form;

        if (!element || !form) {
            return;
        }

        const submitOnModEnter = (event: KeyboardEvent) => {
            if (
                event.key !== 'Enter' ||
                !(event.metaKey || event.ctrlKey) ||
                event.defaultPrevented ||
                event.isComposing ||
                element.disabled
            ) {
                return;
            }

            event.preventDefault();
            form.requestSubmit(element);
        };

        form.addEventListener('keydown', submitOnModEnter);

        return () => form.removeEventListener('keydown', submitOnModEnter);
    }, []);

    return (
        <Button
            ref={button}
            type="submit"
            disabled={disabled || processing}
            aria-keyshortcuts="Meta+Enter Control+Enter"
            {...props}
        >
            {processing ? <Spinner /> : Icon && <Icon />}
            {children}
            <span
                aria-hidden="true"
                className="hidden items-center gap-1.5 pointer-fine:flex"
            >
                <span className="h-3.5 w-px bg-current opacity-25" />
                <span className="flex items-center gap-px text-[0.92em] leading-none font-normal opacity-70">
                    {isMac ? (
                        <span className="text-[1.1em]">⌘</span>
                    ) : (
                        <span className="mr-0.5">Ctrl</span>
                    )}
                    <span className="text-[1.15em]">↵</span>
                </span>
            </span>
        </Button>
    );
}
