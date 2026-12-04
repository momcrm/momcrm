import { Link } from '@inertiajs/react';
import type { InertiaLinkProps } from '@inertiajs/react';
import {
    AlignLeft,
    ArrowDown,
    ArrowUp,
    Calendar,
    ChevronLeft,
    CircleDollarSign,
    Hash,
    Link2,
    List,
    Palette,
    Plus,
    Smile,
    SquareCheck,
    Tag,
    Tags,
    Type,
    UserRound,
    UsersRound,
    X,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import type { ReactNode } from 'react';
import {
    ObjectGlyph,
    objectIcons,
} from '@/components/custom-objects/object-icon';
import { HUE_CHOICES, hueLabel } from '@/components/hue-picker';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';

/**
 * What the pages that add and edit an object's fields share: how an object
 * is named on another object's page, the icon of each kind of field, the
 * picker for the icon of a link's end and the editor of a select's options.
 */

/** An object as another object's page names it. */
export type CatalogObject = {
    key: string;
    label: string;
    icon: string | null;
    hue: number | null;
};

/** An option being edited; one not saved yet has no id. */
export type DraftOption = {
    id: string | null;
    name: string;
    hue: number | null;
};

/** The icon for each kind of field, by what the type is called. */
export const typeIcons: Record<string, LucideIcon> = {
    Text: Type,
    'Long text': AlignLeft,
    Choice: Tag,
    Select: Tag,
    'Multi-select': Tags,
    Labels: Tags,
    'Team member': UserRound,
    'Team members': UsersRound,
    Group: UsersRound,
    Date: Calendar,
    Number: Hash,
    Money: CircleDollarSign,
    Checkbox: SquareCheck,
    Colour: Palette,
    Icon: Smile,
    'Line items': List,
    'Record link': Link2,
};

/**
 * Picks the icon of one end of a link. Until one is picked, the end shows
 * the icon of the object at the other end; picking the same icon again goes
 * back to that.
 */
export function LinkIconPicker({
    value,
    fallback,
    label,
    onChange,
}: {
    value: string | null;
    /** The object whose icon stands in while none is picked. */
    fallback: CatalogObject | null;
    label: string;
    onChange: (icon: string | null) => void;
}) {
    return (
        <DropdownMenu>
            <DropdownMenuTrigger
                type="button"
                aria-label={label}
                className="flex size-control-md shrink-0 items-center justify-center rounded-md border border-border-strong bg-card transition-colors outline-none hover:bg-accent focus-visible:border-ring"
            >
                <ObjectGlyph
                    icon={value ?? fallback?.icon ?? null}
                    hue={null}
                />
            </DropdownMenuTrigger>
            <DropdownMenuContent align="start" className="w-64 p-3">
                <div className="flex flex-wrap gap-1">
                    {Object.entries(objectIcons).map(([key, Icon]) => (
                        <button
                            key={key}
                            type="button"
                            aria-label={key}
                            aria-pressed={value === key}
                            onClick={() => onChange(value === key ? null : key)}
                            className={cn(
                                'flex size-7 items-center justify-center rounded-md border text-muted-foreground',
                                value === key &&
                                    'border-primary bg-primary/8 text-foreground',
                            )}
                        >
                            <Icon className="size-3.5" />
                        </button>
                    ))}
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * The options of a select, in the order they are offered.
 */
export function OptionsEditor({
    options,
    onChange,
    errors,
}: {
    options: DraftOption[];
    onChange: (options: DraftOption[]) => void;
    errors: Record<string, string>;
}) {
    const change = (index: number, changes: Partial<DraftOption>) =>
        onChange(
            options.map((option, position) =>
                position === index ? { ...option, ...changes } : option,
            ),
        );

    const move = (index: number, direction: -1 | 1) => {
        const next = [...options];
        [next[index], next[index + direction]] = [
            next[index + direction],
            next[index],
        ];
        onChange(next);
    };

    return (
        <div className="grid gap-1.5">
            <span className="text-sm font-medium">Options</span>
            <ul className="divide-y rounded-md border">
                {options.map((option, index) => (
                    <li
                        key={option.id ?? `new-${index}`}
                        className="flex h-10 items-center gap-1 px-2"
                    >
                        <DropdownMenu>
                            <DropdownMenuTrigger
                                type="button"
                                aria-label={`Colour of option ${index + 1}`}
                                className="flex size-6 shrink-0 items-center justify-center rounded-md hover:bg-accent"
                            >
                                <span
                                    className="size-2.5 rounded-full hue-dot"
                                    style={hueStyle(option.hue)}
                                />
                            </DropdownMenuTrigger>
                            <DropdownMenuContent
                                align="start"
                                className="w-auto p-1.5"
                            >
                                <div className="grid grid-cols-5 gap-1">
                                    {HUE_CHOICES.map((hue) => (
                                        <DropdownMenuItem
                                            key={hue ?? 'grey'}
                                            aria-label={hueLabel(hue)}
                                            onSelect={() =>
                                                change(index, { hue })
                                            }
                                            className="justify-center p-1.5"
                                        >
                                            <span
                                                className={cn(
                                                    'size-4 rounded-full hue-dot',
                                                    hue === option.hue &&
                                                        'ring-2 ring-ring ring-offset-2 ring-offset-popover',
                                                )}
                                                style={hueStyle(hue)}
                                            />
                                        </DropdownMenuItem>
                                    ))}
                                </div>
                            </DropdownMenuContent>
                        </DropdownMenu>
                        <input
                            value={option.name}
                            onChange={(event) =>
                                change(index, { name: event.target.value })
                            }
                            aria-label={`Option ${index + 1}`}
                            placeholder="Option name"
                            maxLength={50}
                            aria-invalid={
                                errors[`options.${index}.name`]
                                    ? true
                                    : undefined
                            }
                            className="h-8 min-w-0 flex-1 rounded-md border border-transparent bg-transparent px-2 text-sm hover:border-border focus:border-ring focus:outline-none aria-invalid:border-destructive"
                        />
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-7"
                            aria-label={`Move option ${index + 1} up`}
                            disabled={index === 0}
                            onClick={() => move(index, -1)}
                        >
                            <ArrowUp />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-7"
                            aria-label={`Move option ${index + 1} down`}
                            disabled={index === options.length - 1}
                            onClick={() => move(index, 1)}
                        >
                            <ArrowDown />
                        </Button>
                        <Button
                            type="button"
                            variant="ghost"
                            size="icon"
                            className="size-7"
                            aria-label={`Remove option ${index + 1}`}
                            disabled={options.length === 1}
                            onClick={() =>
                                onChange(
                                    options.filter(
                                        (_, position) => position !== index,
                                    ),
                                )
                            }
                        >
                            <X />
                        </Button>
                    </li>
                ))}
            </ul>
            <div>
                <Button
                    type="button"
                    variant="ghost"
                    size="sm"
                    onClick={() =>
                        onChange([
                            ...options,
                            { id: null, name: '', hue: null },
                        ])
                    }
                >
                    <Plus />
                    Add option
                </Button>
            </div>
            <InputError
                message={
                    errors.options ??
                    Object.entries(errors).find(([key]) =>
                        key.startsWith('options.'),
                    )?.[1]
                }
            />
        </div>
    );
}

/**
 * The bar under the app's header on a page that is one step of several:
 * a way back on the left, the step's name in the middle and its action on
 * the right. It stays in view below the header (46px high).
 */
export function StepBar({
    back,
    title,
    children,
}: {
    /** Where the arrow leads: the step before, or the page the steps began on. */
    back: InertiaLinkProps['href'];
    title: string;
    children?: ReactNode;
}) {
    return (
        <div className="sticky top-[46px] z-10 grid h-10 shrink-0 grid-cols-[1fr_auto_1fr] items-center gap-2 border-b bg-background px-3">
            <Link
                href={back}
                aria-label="Back"
                className="flex size-6 items-center justify-center justify-self-start rounded-md text-subtle-foreground transition-colors outline-none hover:bg-foreground/[0.04] hover:text-foreground focus-visible:ring-2 focus-visible:ring-ring/50"
            >
                <ChevronLeft className="size-4" strokeWidth={1.6} />
            </Link>
            <h1 className="truncate text-[13px] font-semibold">{title}</h1>
            <div className="flex items-center gap-2 justify-self-end">
                {children}
            </div>
        </div>
    );
}
