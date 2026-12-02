import type { ReactNode } from 'react';

/**
 * The title row of a customer workspace tab, with its main action.
 */
export function TabHeader({
    title,
    description,
    action,
}: {
    title: string;
    description?: ReactNode;
    action?: ReactNode;
}) {
    return (
        <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 className="text-base font-semibold">{title}</h2>
                {description && (
                    <p className="text-[13px] text-soft-foreground">
                        {description}
                    </p>
                )}
            </div>
            {action}
        </div>
    );
}
