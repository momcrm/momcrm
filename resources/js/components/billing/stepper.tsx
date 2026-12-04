import { Check } from 'lucide-react';
import { cn } from '@/lib/utils';

export type Step = { title: string; description: string };

/**
 * The steps of a billing page, as Amphora's billing shows them: numbered,
 * each with a title and what it does, joined by a line that fills in as
 * they are done.
 */
export default function Stepper({
    steps,
    current,
}: {
    steps: Step[];
    /** The step shown, counted from 1. */
    current: number;
}) {
    return (
        <ol className="flex items-start">
            {steps.map((step, index) => {
                const number = index + 1;
                const isDone = number < current;
                const isCurrent = number === current;
                const isLast = number === steps.length;

                return (
                    <li
                        key={step.title}
                        className={cn(
                            'flex min-w-0 items-start gap-2.5',
                            !isLast && 'flex-1',
                        )}
                        aria-current={isCurrent ? 'step' : undefined}
                    >
                        <span
                            className={cn(
                                'flex size-7 shrink-0 items-center justify-center rounded-full border text-xs font-semibold transition-colors',
                                isDone &&
                                    'border-primary bg-primary text-primary-foreground',
                                isCurrent &&
                                    'border-primary bg-background text-primary ring-4 ring-primary/15',
                                !isDone &&
                                    !isCurrent &&
                                    'bg-background text-muted-foreground',
                            )}
                        >
                            {isDone ? <Check className="size-3.5" /> : number}
                        </span>
                        <span className="min-w-0 pt-0.5">
                            <span
                                className={cn(
                                    'block truncate text-[13px] leading-tight font-medium',
                                    !isCurrent &&
                                        !isDone &&
                                        'text-muted-foreground',
                                )}
                            >
                                {step.title}
                            </span>
                            <span className="hidden truncate text-xs text-muted-foreground sm:block">
                                {step.description}
                            </span>
                        </span>
                        {!isLast && (
                            <span
                                aria-hidden="true"
                                className={cn(
                                    'mx-3 mt-3.5 h-px min-w-6 flex-1 transition-colors',
                                    isDone ? 'bg-primary' : 'bg-border',
                                )}
                            />
                        )}
                    </li>
                );
            })}
        </ol>
    );
}
