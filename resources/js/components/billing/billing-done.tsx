import { Check } from 'lucide-react';
import type { ReactNode } from 'react';

/**
 * The last step of a billing page: what was done, and what to do next.
 */
export default function BillingDone({
    title,
    children,
    actions,
}: {
    title: string;
    children?: ReactNode;
    actions: ReactNode;
}) {
    return (
        <div className="flex flex-col items-center px-6 py-8 text-center">
            <span className="mb-4 flex size-12 items-center justify-center rounded-full bg-success/15 text-success ring-8 ring-success/5">
                <Check className="size-6" strokeWidth={2.5} />
            </span>
            <p className="text-base font-semibold">{title}</p>
            {children && (
                <p className="mt-1 max-w-md text-[13px] text-muted-foreground">
                    {children}
                </p>
            )}
            <div className="mt-5 flex flex-wrap justify-center gap-2">
                {actions}
            </div>
        </div>
    );
}
