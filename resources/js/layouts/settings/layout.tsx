import type { PropsWithChildren } from 'react';
import { cn } from '@/lib/utils';

/**
 * Settings pages take their menu from the sidebar, so this only sets the
 * column they sit in, in the middle of the page. One that lays things out side
 * by side or holds a wide table asks for a wider column with
 * `setLayoutProps({ wide: true })`, and a canvas takes the whole page
 * (`column: 'full'`).
 */
export default function SettingsLayout({
    wide = false,
    column,
    children,
}: PropsWithChildren<{ wide?: boolean; column?: 'full' }>) {
    if (column === 'full') {
        return <>{children}</>;
    }

    return (
        <section
            className={cn(
                'mx-auto flex w-full flex-col gap-8 px-4 pt-6 pb-20 sm:px-8',
                wide ? 'max-w-[960px]' : 'max-w-[760px]',
            )}
        >
            {children}
        </section>
    );
}
