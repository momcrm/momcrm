import type { PropsWithChildren } from 'react';
import { cn } from '@/lib/utils';

/**
 * Settings pages take their menu from the sidebar, so this only sets the
 * column they sit in. Most are forms and keep to a narrow one; a page that
 * lays things out side by side asks for a wide one with
 * `setLayoutProps({ wide: true })`. A page built around one table sits in
 * the middle (`column: 'centered'`), and a canvas takes the whole page
 * (`column: 'full'`).
 */
export default function SettingsLayout({
    wide = false,
    column,
    children,
}: PropsWithChildren<{ wide?: boolean; column?: 'centered' | 'full' }>) {
    if (column === 'full') {
        return <>{children}</>;
    }

    if (column === 'centered') {
        return (
            <section className="mx-auto flex w-full max-w-[760px] flex-col gap-8 px-4 pt-6 pb-20 sm:px-8">
                {children}
            </section>
        );
    }

    return (
        <div className="p-4 md:p-6">
            <section
                className={cn('space-y-12', wide ? 'max-w-4xl' : 'max-w-xl')}
            >
                {children}
            </section>
        </div>
    );
}
