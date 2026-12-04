import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import Stepper from '@/components/billing/stepper';
import type { Step } from '@/components/billing/stepper';

/**
 * The card a billing page is done in: its steps along the top, the step's
 * work in the middle, and what to do next along the bottom, with a
 * summary of what will be billed beside it.
 */
export default function BillingPanel({
    steps,
    current,
    summary,
    actions,
    children,
}: {
    steps: Step[];
    /** The step shown, counted from 1. */
    current: number;
    summary?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}) {
    return (
        <section className="overflow-hidden rounded-xl border bg-card shadow-xs">
            <header className="border-b bg-muted/40 px-5 py-4">
                <Stepper steps={steps} current={current} />
            </header>
            <div className="p-5">{children}</div>
            {(summary || actions) && (
                <footer className="flex flex-wrap items-center justify-between gap-3 border-t bg-muted/30 px-5 py-3">
                    <div className="min-w-0 text-[13px] text-muted-foreground">
                        {summary}
                    </div>
                    <div className="flex flex-wrap gap-2">{actions}</div>
                </footer>
            )}
        </section>
    );
}

/**
 * What a billing page shows when there is nothing to bill: an icon, why,
 * and where to go instead.
 */
export function BillingEmpty({
    icon: Icon,
    title,
    children,
    action,
}: {
    icon: LucideIcon;
    title: string;
    children?: ReactNode;
    action?: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center rounded-lg border border-dashed px-6 py-10 text-center">
            <span className="mb-3 flex size-10 items-center justify-center rounded-full bg-muted text-muted-foreground">
                <Icon className="size-5" />
            </span>
            <p className="text-sm font-medium">{title}</p>
            {children && (
                <p className="mt-1 max-w-sm text-[13px] text-muted-foreground">
                    {children}
                </p>
            )}
            {action && <div className="mt-4">{action}</div>}
        </div>
    );
}
