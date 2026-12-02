import { Head, router } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    Boxes,
    Eye,
    EyeOff,
    FolderKanban,
    Plus,
    RotateCcw,
    Star,
    Trash2,
    UsersRound,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { sidebarLinks, workspaceNavigation } from '@/lib/workspace-navigation';
import { reset, update } from '@/routes/sidebar-settings';
import type { SidebarBlockKey, SidebarLayout, SidebarLinkKey } from '@/types';

type ItemKey = SidebarLinkKey | SidebarBlockKey;

const blocks: Record<
    SidebarBlockKey,
    { title: string; description: string; icon: LucideIcon }
> = {
    favorites: {
        title: 'Favorites',
        description: 'What each person starred',
        icon: Star,
    },
    'recent-projects': {
        title: 'Projects',
        description: 'Recently updated projects',
        icon: FolderKanban,
    },
    groups: {
        title: 'Groups',
        description: "The team's groups",
        icon: UsersRound,
    },
    objects: {
        title: 'Objects',
        description: 'Your custom objects',
        icon: Boxes,
    },
};

const MAX_TITLE_LENGTH = 40;

const saveOptions = {
    preserveScroll: true,
    onError: (errors: Record<string, string>) => {
        const message = Object.values(errors)[0];

        if (message) {
            toast.error(message);
        }
    },
};

function isBlock(key: ItemKey): key is SidebarBlockKey {
    return key in blocks;
}

/**
 * Settings → Sidebar: the order of the sidebar everyone in the team sees.
 * Sections and the links in them move with the arrows, a link moving past
 * the end of its section into the next one. Hidden pages stay in the
 * command palette.
 */
export default function SidebarSettings({
    sidebar,
    isDefault,
}: {
    sidebar: SidebarLayout;
    isDefault: boolean;
}) {
    return (
        <>
            <Head title="Sidebar" />

            <h1 className="sr-only">Sidebar</h1>

            <div className="space-y-6">
                <Heading
                    variant="small"
                    title="Sidebar"
                    description="Arrange the sidebar for everyone in the team. Favorites stay personal; hidden pages can still be opened with the / search."
                />

                <SidebarEditor
                    key={JSON.stringify(sidebar)}
                    sidebar={sidebar}
                    isDefault={isDefault}
                />
            </div>
        </>
    );
}

function SidebarEditor({
    sidebar,
    isDefault,
}: {
    sidebar: SidebarLayout;
    isDefault: boolean;
}) {
    const [sections, setSections] = useState(sidebar.sections);
    const [hidden, setHidden] = useState(sidebar.hidden);
    const [processing, setProcessing] = useState(false);
    const links = sidebarLinks();
    const isDirty =
        JSON.stringify({ sections, hidden }) !== JSON.stringify(sidebar);

    const linkIndexes = sections.flatMap((section, index) =>
        section.type === 'links' ? [index] : [],
    );

    const moveSection = (index: number, direction: -1 | 1) => {
        const to = index + direction;

        if (to < 0 || to >= sections.length) {
            return;
        }

        const next = [...sections];
        [next[index], next[to]] = [next[to], next[index]];
        setSections(next);
    };

    const updateLinks = (
        index: number,
        change: (items: SidebarLinkKey[]) => SidebarLinkKey[],
        next = [...sections],
    ) => {
        const section = next[index];

        if (section.type === 'links') {
            next[index] = { ...section, items: change(section.items) };
        }

        return next;
    };

    const moveLink = (
        sectionIndex: number,
        itemIndex: number,
        direction: -1 | 1,
    ) => {
        const section = sections[sectionIndex];

        if (section.type !== 'links') {
            return;
        }

        const key = section.items[itemIndex];
        const to = itemIndex + direction;

        if (to >= 0 && to < section.items.length) {
            setSections(
                updateLinks(sectionIndex, (items) => {
                    const next = [...items];
                    [next[itemIndex], next[to]] = [next[to], next[itemIndex]];

                    return next;
                }),
            );

            return;
        }

        const target =
            linkIndexes[linkIndexes.indexOf(sectionIndex) + direction];

        if (target === undefined) {
            return;
        }

        const without = updateLinks(sectionIndex, (items) =>
            items.filter((item) => item !== key),
        );
        setSections(
            updateLinks(
                target,
                (items) =>
                    direction === -1 ? [...items, key] : [key, ...items],
                without,
            ),
        );
    };

    const hideLink = (sectionIndex: number, key: SidebarLinkKey) => {
        setSections(
            updateLinks(sectionIndex, (items) =>
                items.filter((item) => item !== key),
            ),
        );
        setHidden([...hidden, key]);
    };

    const hideBlock = (index: number, key: SidebarBlockKey) => {
        setSections(sections.filter((_, other) => other !== index));
        setHidden([...hidden, key]);
    };

    const removeSection = (index: number) => {
        const section = sections[index];

        setSections(sections.filter((_, other) => other !== index));

        if (section.type === 'links') {
            setHidden([...hidden, ...section.items]);
        }
    };

    const renameSection = (index: number, title: string) => {
        const next = [...sections];
        const section = next[index];

        if (section.type === 'links') {
            next[index] = { ...section, title: title === '' ? null : title };
            setSections(next);
        }
    };

    const show = (key: ItemKey) => {
        setHidden(hidden.filter((item) => item !== key));

        if (isBlock(key)) {
            setSections([...sections, { type: 'block', key }]);

            return;
        }

        const home = defaultSectionTitle(key);
        const target = sections.findIndex(
            (section) => section.type === 'links' && section.title === home,
        );

        if (target === -1) {
            setSections([
                ...sections,
                { type: 'links', title: home, items: [key] },
            ]);

            return;
        }

        setSections(updateLinks(target, (items) => [...items, key]));
    };

    const save = () =>
        router.put(
            update.url(),
            { sections, hidden },
            {
                ...saveOptions,
                onStart: () => setProcessing(true),
                onFinish: () => setProcessing(false),
            },
        );

    const resetToDefault = () =>
        router.delete(reset.url(), {
            ...saveOptions,
            onStart: () => setProcessing(true),
            onFinish: () => setProcessing(false),
        });

    return (
        <div className="space-y-4">
            {sections.map((section, index) => {
                const isFirst = index === 0;
                const isLast = index === sections.length - 1;

                if (section.type === 'block') {
                    const block = blocks[section.key];

                    return (
                        <section
                            key={section.key}
                            className="flex min-h-12 items-center gap-3 rounded-lg border bg-card px-3 py-1.5 shadow-xs"
                        >
                            <block.icon className="size-4 shrink-0 text-muted-foreground" />
                            <div className="min-w-0 flex-1">
                                <p className="truncate text-sm font-medium">
                                    {block.title}
                                </p>
                                <p className="truncate text-xs text-muted-foreground">
                                    {block.description}
                                </p>
                            </div>
                            <MoveButtons
                                label={block.title}
                                canMoveUp={!isFirst}
                                canMoveDown={!isLast}
                                onMove={(direction) =>
                                    moveSection(index, direction)
                                }
                            />
                            <IconButton
                                label={`Hide ${block.title}`}
                                icon={EyeOff}
                                onClick={() => hideBlock(index, section.key)}
                            />
                        </section>
                    );
                }

                const name = section.title ?? 'Section without a heading';
                const position = linkIndexes.indexOf(index);

                return (
                    <section
                        key={`links-${index}`}
                        className="overflow-hidden rounded-lg border bg-card shadow-xs"
                    >
                        <header className="flex items-center gap-2 border-b bg-muted/40 px-3 py-1.5">
                            <Input
                                value={section.title ?? ''}
                                maxLength={MAX_TITLE_LENGTH}
                                placeholder="No heading"
                                aria-label="Section heading"
                                className="h-8 flex-1 border-transparent bg-transparent px-1 text-xs font-medium tracking-wide uppercase shadow-none focus-visible:bg-background"
                                onChange={(event) =>
                                    renameSection(index, event.target.value)
                                }
                            />
                            <MoveButtons
                                label={name}
                                canMoveUp={!isFirst}
                                canMoveDown={!isLast}
                                onMove={(direction) =>
                                    moveSection(index, direction)
                                }
                            />
                            <IconButton
                                label={`Remove ${name}`}
                                icon={Trash2}
                                onClick={() => removeSection(index)}
                            />
                        </header>

                        {section.items.length === 0 ? (
                            <p className="px-3 py-3 text-xs text-muted-foreground">
                                No links yet. Move links here with the arrows,
                                or show a hidden one.
                            </p>
                        ) : (
                            <ul className="divide-y">
                                {section.items.map((key, itemIndex) => {
                                    const link = links.get(key);

                                    if (!link) {
                                        return null;
                                    }

                                    return (
                                        <li
                                            key={key}
                                            className="flex h-10 items-center gap-3 px-3"
                                        >
                                            {link.icon && (
                                                <link.icon className="size-4 shrink-0 text-muted-foreground" />
                                            )}
                                            <span className="min-w-0 flex-1 truncate text-sm">
                                                {link.title}
                                            </span>
                                            <MoveButtons
                                                label={link.title}
                                                canMoveUp={
                                                    itemIndex > 0 ||
                                                    position > 0
                                                }
                                                canMoveDown={
                                                    itemIndex <
                                                        section.items.length -
                                                            1 ||
                                                    position <
                                                        linkIndexes.length - 1
                                                }
                                                onMove={(direction) =>
                                                    moveLink(
                                                        index,
                                                        itemIndex,
                                                        direction,
                                                    )
                                                }
                                            />
                                            <IconButton
                                                label={`Hide ${link.title}`}
                                                icon={EyeOff}
                                                onClick={() =>
                                                    hideLink(index, key)
                                                }
                                            />
                                        </li>
                                    );
                                })}
                            </ul>
                        )}
                    </section>
                );
            })}

            <Button
                variant="outline"
                onClick={() =>
                    setSections([
                        ...sections,
                        { type: 'links', title: 'New section', items: [] },
                    ])
                }
            >
                <Plus />
                Add section
            </Button>

            {hidden.length > 0 && (
                <section className="space-y-2">
                    <div>
                        <h2 className="text-sm font-medium">Hidden</h2>
                        <p className="text-xs text-muted-foreground">
                            Out of the sidebar for everyone. Pages can still be
                            opened with the / search.
                        </p>
                    </div>
                    <ul className="divide-y rounded-lg border bg-card shadow-xs">
                        {hidden.map((key) => {
                            const item = isBlock(key)
                                ? blocks[key]
                                : links.get(key);

                            if (!item) {
                                return null;
                            }

                            return (
                                <li
                                    key={key}
                                    className="flex h-10 items-center gap-3 px-3"
                                >
                                    {item.icon && (
                                        <item.icon className="size-4 shrink-0 text-muted-foreground opacity-60" />
                                    )}
                                    <span className="min-w-0 flex-1 truncate text-sm text-muted-foreground">
                                        {item.title}
                                    </span>
                                    <Button
                                        variant="ghost"
                                        size="sm"
                                        className="h-7"
                                        onClick={() => show(key)}
                                    >
                                        <Eye />
                                        Show
                                    </Button>
                                </li>
                            );
                        })}
                    </ul>
                </section>
            )}

            <div className="flex flex-wrap items-center gap-2 border-t pt-4">
                <Button disabled={!isDirty || processing} onClick={save}>
                    Save
                </Button>
                {isDirty && (
                    <Button
                        variant="ghost"
                        disabled={processing}
                        onClick={() => {
                            setSections(sidebar.sections);
                            setHidden(sidebar.hidden);
                        }}
                    >
                        Discard changes
                    </Button>
                )}
                {!isDefault && (
                    <Button
                        variant="ghost"
                        className="ml-auto"
                        disabled={processing}
                        onClick={resetToDefault}
                    >
                        <RotateCcw />
                        Reset to default
                    </Button>
                )}
            </div>
        </div>
    );
}

function MoveButtons({
    label,
    canMoveUp,
    canMoveDown,
    onMove,
}: {
    label: string;
    canMoveUp: boolean;
    canMoveDown: boolean;
    onMove: (direction: -1 | 1) => void;
}) {
    return (
        <span className="flex">
            <IconButton
                label={`Move ${label} up`}
                icon={ArrowUp}
                disabled={!canMoveUp}
                onClick={() => onMove(-1)}
            />
            <IconButton
                label={`Move ${label} down`}
                icon={ArrowDown}
                disabled={!canMoveDown}
                onClick={() => onMove(1)}
            />
        </span>
    );
}

function IconButton({
    label,
    icon: Icon,
    disabled = false,
    onClick,
}: {
    label: string;
    icon: LucideIcon;
    disabled?: boolean;
    onClick: () => void;
}) {
    return (
        <Button
            variant="ghost"
            size="icon"
            className="size-7"
            aria-label={label}
            title={label}
            disabled={disabled}
            onClick={onClick}
        >
            <Icon />
        </Button>
    );
}

/**
 * The heading of the section a link sits in by default, where it goes back
 * to when shown again.
 */
function defaultSectionTitle(key: SidebarLinkKey): string | null {
    const section = workspaceNavigation().find((candidate) =>
        candidate.items.some((item) => item.key === key),
    );

    return section?.title ?? null;
}
