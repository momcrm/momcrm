import { Keys } from '@/components/keys';
import {
    Dialog,
    DialogBody,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { shortcutDestinations } from '@/lib/workspace-navigation';

type Shortcut = {
    label: string;
    keys: string[];
    isSequence?: boolean;
};

const general: Shortcut[] = [
    { label: 'Command menu', keys: ['⌘', 'K'] },
    { label: 'Search', keys: ['/'] },
    { label: 'Keyboard shortcuts', keys: ['?'] },
    { label: 'Toggle sidebar', keys: ['⌘', 'B'] },
    { label: 'Save or submit a form', keys: ['⌘', '↵'] },
    { label: 'Close panel or dialog', keys: ['esc'] },
];

const commandMenu: Shortcut[] = [
    { label: 'Move selection', keys: ['↑', '↓'] },
    { label: 'Run command', keys: ['↵'] },
];

function ShortcutList({
    title,
    shortcuts,
}: {
    title: string;
    shortcuts: Shortcut[];
}) {
    return (
        <section>
            <h3 className="mb-1 text-[11px] font-medium tracking-wide text-muted-foreground uppercase">
                {title}
            </h3>
            <ul className="divide-y">
                {shortcuts.map((shortcut) => (
                    <li
                        key={shortcut.label}
                        className="flex items-center justify-between gap-4 py-1.5 text-sm"
                    >
                        <span className="truncate">{shortcut.label}</span>
                        {shortcut.isSequence ? (
                            <span className="flex shrink-0 items-center gap-1.5 text-xs text-muted-foreground">
                                <Keys keys={[shortcut.keys[0]]} />
                                then
                                <Keys keys={shortcut.keys.slice(1)} />
                            </span>
                        ) : (
                            <Keys keys={shortcut.keys} />
                        )}
                    </li>
                ))}
            </ul>
        </section>
    );
}

/**
 * Every keyboard shortcut in the app, opened with "?" or from the account
 * menu. The "G then key" list comes from the same destinations the shortcuts
 * use, so it never drifts from what the keys do.
 */
export function KeyboardShortcutsDialog({
    open,
    onOpenChange,
}: {
    open: boolean;
    onOpenChange: (open: boolean) => void;
}) {
    const navigate: Shortcut[] = shortcutDestinations().map((item) => ({
        label: `Go to ${item.title}`,
        keys: ['g', item.shortcut ?? ''],
        isSequence: true,
    }));

    const columns: { title: string; shortcuts: Shortcut[] }[][] = [
        [
            { title: 'General', shortcuts: general },
            { title: 'Command menu', shortcuts: commandMenu },
        ],
        [{ title: 'Navigate', shortcuts: navigate }],
    ];

    return (
        <Dialog open={open} onOpenChange={onOpenChange}>
            <DialogContent className="sm:max-w-2xl">
                <DialogHeader>
                    <DialogTitle>Keyboard shortcuts</DialogTitle>
                    <DialogDescription className="sr-only">
                        Every keyboard shortcut in the app.
                    </DialogDescription>
                </DialogHeader>
                <DialogBody>
                    <div className="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                        {columns.map((column, index) => (
                            <div key={index} className="space-y-5">
                                {column.map((list) => (
                                    <ShortcutList key={list.title} {...list} />
                                ))}
                            </div>
                        ))}
                    </div>
                </DialogBody>
            </DialogContent>
        </Dialog>
    );
}
