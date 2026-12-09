import { Check, ChevronDown, X } from 'lucide-react';
import type { CSSProperties } from 'react';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuRadioGroup,
    DropdownMenuRadioItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';
import type { Choice } from '@/types';

/**
 * Each step points right; every step but the first is notched on its left to
 * take the point of the one before it.
 */
function arrow(isFirst: boolean): CSSProperties {
    return {
        clipPath: isFirst
            ? 'polygon(0 0, calc(100% - 10px) 0, 100% 50%, calc(100% - 10px) 100%, 0 100%)'
            : 'polygon(0 0, calc(100% - 10px) 0, 100% 50%, calc(100% - 10px) 100%, 0 100%, 10px 50%)',
    };
}

/**
 * A record's statuses as a row of arrows, from the first open one to the
 * ones that mean it was won, so where it stands reads at a glance. The
 * statuses that mean it was lost fold into one last step. Clicking a step
 * moves the record there.
 */
export default function StatusPath({
    statuses,
    value,
    onChange,
    disabled = false,
}: {
    statuses: Choice[];
    value: string | null;
    onChange: (statusId: string) => void;
    disabled?: boolean;
}) {
    const steps = statuses.filter((status) => status.category !== 'lost');
    const lostStatuses = statuses.filter(
        (status) => status.category === 'lost',
    );
    const currentLost = lostStatuses.find((status) => status.id === value);
    const currentIndex = steps.findIndex((status) => status.id === value);

    return (
        <ol className="flex w-full min-w-0 gap-0.5" aria-label="Status">
            {steps.map((status, index) => {
                const isCurrent = index === currentIndex;
                const isPassed = currentIndex !== -1 && index < currentIndex;

                return (
                    <li
                        key={status.id}
                        className="min-w-0 flex-auto"
                        style={{
                            ...hueStyle(status.hue),
                            ...arrow(index === 0),
                        }}
                    >
                        <button
                            type="button"
                            disabled={disabled || isCurrent}
                            aria-current={isCurrent ? 'step' : undefined}
                            onClick={() => onChange(status.id)}
                            title={status.name}
                            className={cn(
                                'flex h-8 w-full min-w-0 items-center justify-center gap-1.5 pr-2.5 pl-4 text-xs font-medium transition-colors duration-150 ease-snappy disabled:cursor-default',
                                index === 0 && 'pl-3',
                                isCurrent && 'hue-dot text-white',
                                isPassed && 'hue-soft',
                                !isCurrent &&
                                    !isPassed &&
                                    'bg-muted text-muted-foreground enabled:hover:bg-accent enabled:hover:text-foreground',
                            )}
                        >
                            {isPassed && (
                                <Check className="size-3.5 shrink-0" />
                            )}
                            <span className="truncate">{status.name}</span>
                        </button>
                    </li>
                );
            })}

            {lostStatuses.length > 0 && (
                <li
                    className="min-w-0 flex-auto"
                    style={arrow(steps.length === 0)}
                >
                    <DropdownMenu>
                        <DropdownMenuTrigger
                            disabled={disabled}
                            className={cn(
                                'flex h-8 w-full min-w-0 items-center justify-center gap-1.5 pr-3 pl-4 text-xs font-medium transition-colors duration-150 ease-snappy disabled:cursor-default',
                                currentLost
                                    ? 'bg-destructive/12 text-destructive'
                                    : 'bg-muted text-muted-foreground enabled:hover:bg-accent enabled:hover:text-foreground',
                            )}
                        >
                            <X className="size-3.5 shrink-0" />
                            <span className="truncate">
                                {currentLost?.name ?? 'Lost'}
                            </span>
                            {!disabled && (
                                <ChevronDown className="size-3 shrink-0 opacity-60" />
                            )}
                        </DropdownMenuTrigger>
                        <DropdownMenuContent align="end" className="w-48">
                            <DropdownMenuRadioGroup
                                value={currentLost?.id ?? ''}
                                onValueChange={(next) =>
                                    next !== value && onChange(next)
                                }
                            >
                                {lostStatuses.map((status) => (
                                    <DropdownMenuRadioItem
                                        key={status.id}
                                        value={status.id}
                                    >
                                        <span
                                            aria-hidden
                                            className="size-2 rounded-[3px] hue-dot"
                                            style={hueStyle(status.hue)}
                                        />
                                        {status.name}
                                    </DropdownMenuRadioItem>
                                ))}
                            </DropdownMenuRadioGroup>
                        </DropdownMenuContent>
                    </DropdownMenu>
                </li>
            )}
        </ol>
    );
}
