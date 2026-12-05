import { Check } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import {
    DropdownMenu,
    DropdownMenuCheckboxItem,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { hueStyle } from '@/lib/colors';

/**
 * How an editor leaves its cell: on to the next or the previous cell that can
 * be edited, back to the cell's own edit button (after the keyboard closed
 * it), or nowhere in particular.
 */
export type RecordCellClose = (then?: 'next' | 'previous' | 'focus') => void;

/**
 * What a column's editor is given: the row whose cell is being edited, and
 * the way out. The editor saves the change itself.
 */
export type RecordCellEditorContext<TRow> = {
    row: TRow;
    close: RecordCellClose;
};

export type RecordEditorOption = {
    value: string;
    label: string;
    hue?: number | null;
};

/** How many options a menu holds before it grows a search box. */
const SEARCH_FROM = 8;

/**
 * A cell edited as text: an input laid over the cell. Enter, Tab and
 * clicking away save; Escape leaves the value as it was.
 */
export function RecordTextEditor({
    label,
    value,
    type = 'text',
    inputMode,
    placeholder,
    maxLength,
    isRequired = false,
    normalise,
    onSave,
    close,
}: {
    /** What is being edited, for screen readers. */
    label: string;
    value: string | number | null;
    type?: 'text' | 'number' | 'date';
    inputMode?: 'text' | 'email' | 'tel' | 'url' | 'decimal';
    placeholder?: string;
    maxLength?: number;
    /** A value that can't be emptied: leaving it empty changes nothing. */
    isRequired?: boolean;
    /** Tidies what was typed before it is compared and saved. */
    normalise?: (text: string) => string;
    /** Called with null when the value was cleared, and only on a change. */
    onSave: (value: string | null) => void;
    close: RecordCellClose;
}) {
    const initial = value === null ? '' : String(value);
    const isDone = useRef(false);

    const finish = (
        text: string | null,
        then?: 'next' | 'previous' | 'focus',
    ) => {
        if (isDone.current) {
            return;
        }

        isDone.current = true;

        if (text !== null) {
            const next = normalise ? normalise(text.trim()) : text.trim();

            if (next !== initial && !(isRequired && next === '')) {
                onSave(next === '' ? null : next);
            }
        }

        close(then);
    };

    return (
        <input
            autoFocus
            type={type}
            inputMode={inputMode}
            step={type === 'number' ? 'any' : undefined}
            defaultValue={initial}
            placeholder={placeholder}
            maxLength={maxLength}
            aria-label={label}
            onFocus={(event) => event.currentTarget.select()}
            onBlur={(event) => finish(event.currentTarget.value)}
            onKeyDown={(event) => {
                if (event.key === 'Enter') {
                    event.preventDefault();
                    finish(event.currentTarget.value, 'focus');
                } else if (event.key === 'Escape') {
                    event.preventDefault();
                    finish(null, 'focus');
                } else if (event.key === 'Tab') {
                    event.preventDefault();
                    finish(
                        event.currentTarget.value,
                        event.shiftKey ? 'previous' : 'next',
                    );
                }
            }}
            className="absolute top-0 left-0 h-[calc(100%+1px)] w-[calc(100%+1px)] min-w-40 rounded-[4px] border border-primary bg-background px-2 text-[13px] text-foreground shadow-md outline-none placeholder:text-subtle-foreground"
        />
    );
}

/**
 * The box a menu's options are searched from. Typing mustn't jump between
 * the menu's items, so only the keys that move on are let through.
 */
function OptionSearch({
    term,
    onTermChange,
    onEnter,
}: {
    term: string;
    onTermChange: (term: string) => void;
    onEnter: () => void;
}) {
    const input = useRef<HTMLInputElement>(null);

    useEffect(() => {
        // The menu takes the focus as it opens; typing should search instead.
        const frame = requestAnimationFrame(() => input.current?.focus());

        return () => cancelAnimationFrame(frame);
    }, []);

    return (
        <>
            <input
                ref={input}
                value={term}
                onChange={(event) => onTermChange(event.target.value)}
                onKeyDown={(event) => {
                    if (event.key === 'Escape') {
                        return;
                    }

                    event.stopPropagation();

                    if (event.key === 'ArrowDown') {
                        event.preventDefault();
                        event.currentTarget
                            .closest('[role="menu"]')
                            ?.querySelector<HTMLElement>(
                                '[role="menuitem"], [role="menuitemcheckbox"]',
                            )
                            ?.focus();
                    } else if (event.key === 'Enter') {
                        event.preventDefault();
                        onEnter();
                    }
                }}
                placeholder="Search…"
                aria-label="Search the options"
                className="h-8 w-full bg-transparent px-2 text-sm outline-none placeholder:text-subtle-foreground"
            />
            <DropdownMenuSeparator />
        </>
    );
}

function OptionLabel({ option }: { option: RecordEditorOption }) {
    return (
        <>
            {option.hue !== undefined && (
                <span
                    aria-hidden
                    className="size-2 shrink-0 rounded-[3px] hue-dot"
                    style={hueStyle(option.hue)}
                />
            )}
            <span className="truncate">{option.label}</span>
        </>
    );
}

function matching(
    options: RecordEditorOption[],
    term: string,
): RecordEditorOption[] {
    const needle = term.trim().toLowerCase();

    return needle === ''
        ? options
        : options.filter((option) =>
              option.label.toLowerCase().includes(needle),
          );
}

/**
 * A cell edited by picking one value: a menu that opens from the cell and
 * saves as soon as something is picked.
 */
export function RecordSelectEditor({
    label,
    value,
    options,
    none,
    isLoading = false,
    onSave,
    close,
}: {
    /** What is being edited, for screen readers. */
    label: string;
    value: string | null;
    options: RecordEditorOption[];
    /** What picking nothing is called. Leave out when there must be a value. */
    none?: string;
    /** The options are still being fetched. */
    isLoading?: boolean;
    /** Called only on a change. */
    onSave: (value: string | null) => void;
    close: RecordCellClose;
}) {
    const [term, setTerm] = useState('');
    const wasClickedAway = useRef(false);
    const matches = matching(options, term);
    const pick = (next: string | null) => {
        if (next !== value) {
            onSave(next);
        }
    };

    return (
        <DropdownMenu
            open
            modal={false}
            onOpenChange={(isOpen) => {
                if (!isOpen) {
                    close(wasClickedAway.current ? undefined : 'focus');
                }
            }}
        >
            <DropdownMenuTrigger
                aria-label={label}
                className="absolute inset-0 outline-none"
            />
            <DropdownMenuContent
                align="start"
                sideOffset={2}
                className="max-h-72 w-52 overflow-y-auto"
                onInteractOutside={() => {
                    wasClickedAway.current = true;
                }}
            >
                {options.length >= SEARCH_FROM && (
                    <OptionSearch
                        term={term}
                        onTermChange={setTerm}
                        onEnter={() => {
                            if (matches[0]) {
                                pick(matches[0].value);
                                close('focus');
                            }
                        }}
                    />
                )}
                {none !== undefined && value !== null && term === '' && (
                    <DropdownMenuItem onSelect={() => pick(null)}>
                        <span className="text-muted-foreground">{none}</span>
                    </DropdownMenuItem>
                )}
                {matches.length === 0 && (
                    <p className="px-2 py-1.5 text-sm text-muted-foreground">
                        {isLoading
                            ? 'Loading…'
                            : options.length === 0
                              ? 'Nothing to pick from yet.'
                              : 'No matches.'}
                    </p>
                )}
                {matches.map((option) => (
                    <DropdownMenuItem
                        key={option.value}
                        onSelect={() => pick(option.value)}
                    >
                        <OptionLabel option={option} />
                        {option.value === value && (
                            <Check className="ml-auto size-3.5" />
                        )}
                    </DropdownMenuItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}

/**
 * A cell edited by ticking any number of values. The menu stays open while
 * they are ticked and saves once, when it closes.
 */
export function RecordMultiSelectEditor({
    label,
    value,
    options,
    onSave,
    close,
}: {
    /** What is being edited, for screen readers. */
    label: string;
    value: string[];
    options: RecordEditorOption[];
    /** Called only on a change, with the values in the options' order. */
    onSave: (value: string[]) => void;
    close: RecordCellClose;
}) {
    const [term, setTerm] = useState('');
    const [picked, setPicked] = useState(value);
    const wasClickedAway = useRef(false);
    const matches = matching(options, term);
    const toggle = (optionValue: string) =>
        setPicked((current) =>
            current.includes(optionValue)
                ? current.filter((id) => id !== optionValue)
                : options
                      .map((option) => option.value)
                      .filter(
                          (id) => id === optionValue || current.includes(id),
                      ),
        );

    return (
        <DropdownMenu
            open
            modal={false}
            onOpenChange={(isOpen) => {
                if (isOpen) {
                    return;
                }

                const before = options
                    .map((option) => option.value)
                    .filter((id) => value.includes(id));

                if (picked.join() !== before.join()) {
                    onSave(picked);
                }

                close(wasClickedAway.current ? undefined : 'focus');
            }}
        >
            <DropdownMenuTrigger
                aria-label={label}
                className="absolute inset-0 outline-none"
            />
            <DropdownMenuContent
                align="start"
                sideOffset={2}
                className="max-h-72 w-52 overflow-y-auto"
                onInteractOutside={() => {
                    wasClickedAway.current = true;
                }}
            >
                {options.length >= SEARCH_FROM && (
                    <OptionSearch
                        term={term}
                        onTermChange={setTerm}
                        onEnter={() => {
                            if (matches[0]) {
                                toggle(matches[0].value);
                            }
                        }}
                    />
                )}
                {matches.length === 0 && (
                    <p className="px-2 py-1.5 text-sm text-muted-foreground">
                        {options.length === 0
                            ? 'Nothing to pick from yet.'
                            : 'No matches.'}
                    </p>
                )}
                {matches.map((option) => (
                    <DropdownMenuCheckboxItem
                        key={option.value}
                        checked={picked.includes(option.value)}
                        onCheckedChange={() => toggle(option.value)}
                        onSelect={(event) => event.preventDefault()}
                    >
                        <OptionLabel option={option} />
                    </DropdownMenuCheckboxItem>
                ))}
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
