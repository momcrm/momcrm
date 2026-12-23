import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import InputError from '@/components/input-error';
import { Label } from '@/components/ui/label';
import { cn } from '@/lib/utils';

/**
 * The top of a settings page: its icon, its name, a sentence or two on what it
 * is for, and what can be done from it. The page's only h1.
 */
export function SettingsHeader({
    icon: Icon,
    tile,
    title,
    description,
    action,
    children,
}: {
    icon?: LucideIcon;
    /** Shown in the icon's place, such as a team's initials. */
    tile?: ReactNode;
    title: ReactNode;
    description?: ReactNode;
    action?: ReactNode;
    /** Shown under the description, such as a badge. */
    children?: ReactNode;
}) {
    return (
        <header className="flex flex-wrap items-start gap-4">
            {tile}
            {Icon && (
                <span
                    aria-hidden
                    className="flex size-12 shrink-0 items-center justify-center rounded-xl border bg-card text-muted-foreground shadow-xs"
                >
                    <Icon className="size-5" />
                </span>
            )}
            <div className="min-w-48 flex-1 space-y-0.5">
                <h1 className="truncate text-xl font-semibold tracking-tight">
                    {title}
                </h1>
                {description && (
                    <p className="max-w-prose text-sm text-muted-foreground">
                        {description}
                    </p>
                )}
                {children}
            </div>
            {action && (
                <div className="flex shrink-0 flex-wrap gap-2">{action}</div>
            )}
        </header>
    );
}

/**
 * A card of related settings with a title and a sentence on what they are
 * for, its rows divided by hairlines.
 */
export function SettingsSection({
    title,
    description,
    tone = 'default',
    action,
    children,
}: {
    title: string;
    description?: ReactNode;
    tone?: 'default' | 'destructive';
    /** What can be done to the whole card, such as adding a row to it. */
    action?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section
            className={cn(
                'overflow-hidden rounded-xl border bg-card shadow-xs',
                tone === 'destructive' && 'border-destructive/30',
            )}
        >
            <header
                className={cn(
                    'flex items-start justify-between gap-4 border-b bg-muted/40 px-4 py-3',
                    tone === 'destructive' &&
                        'border-destructive/20 bg-destructive/5',
                )}
            >
                <div className="min-w-0">
                    <h3
                        className={cn(
                            'text-sm font-semibold',
                            tone === 'destructive' && 'text-destructive',
                        )}
                    >
                        {title}
                    </h3>
                    {description && (
                        <p className="mt-0.5 text-xs text-muted-foreground">
                            {description}
                        </p>
                    )}
                </div>
                {action && <div className="shrink-0">{action}</div>}
            </header>
            <div className="divide-y">{children}</div>
        </section>
    );
}

/**
 * The foot of a form that fills a SettingsSection, holding its buttons. Give
 * the form `divide-y` so its rows and this are ruled off like the card's.
 */
export function SettingsFooter({ children }: { children: ReactNode }) {
    return (
        <div className="flex items-center justify-end gap-2 bg-muted/40 px-4 py-3">
            {children}
        </div>
    );
}

/**
 * One setting: what it is on the left, its control on the right, stacked on
 * narrow screens, as staff-vue's settings rows are.
 */
export function SettingsRow({
    label,
    htmlFor,
    description,
    error,
    children,
}: {
    label: string;
    htmlFor?: string;
    description?: ReactNode;
    error?: string;
    children: ReactNode;
}) {
    return (
        <div className="grid gap-2.5 px-4 py-3.5 sm:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] sm:items-start sm:gap-8">
            <div className="min-w-0 sm:pt-1.5">
                {htmlFor ? (
                    <Label htmlFor={htmlFor} className="text-sm font-medium">
                        {label}
                    </Label>
                ) : (
                    <p className="text-sm font-medium">{label}</p>
                )}
                {description && (
                    <p className="mt-0.5 text-xs text-muted-foreground">
                        {description}
                    </p>
                )}
            </div>
            <div className="min-w-0">
                {children}
                <InputError message={error} className="mt-1.5" />
            </div>
        </div>
    );
}
