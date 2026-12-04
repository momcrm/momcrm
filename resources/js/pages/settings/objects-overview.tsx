import { Head, Link } from '@inertiajs/react';
import { ChevronDown, Maximize, Minus, Plus } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import type { PointerEvent as ReactPointerEvent } from 'react';
import {
    ObjectGlyph,
    ObjectSource,
} from '@/components/custom-objects/object-icon';
import { cn } from '@/lib/utils';
import { edit, fields, overview } from '@/routes/custom-objects';
import { edit as editTeam } from '@/routes/team';

type Field = {
    name: string;
    /** The object the field links to: a built-in kind or a custom object's id. */
    links_to: string | null;
};

type ObjectNode = {
    /** A built-in kind ("ticket") or a custom object's id. */
    key: string;
    label: string;
    icon: string | null;
    hue: number | null;
    is_standard: boolean;
    records_count: number;
    fields: Field[];
};

/** Where the diagram sits in its frame, and how far it is zoomed. */
type View = { x: number; y: number; zoom: number };

type Placed = {
    node: ObjectNode;
    links: Field[];
    others: Field[];
    column: number;
    x: number;
    y: number;
    height: number;
};

const CARD_WIDTH = 248;
const HEADER_HEIGHT = 40;
const ROW_HEIGHT = 28;
const BOX_PADDING = 4;
const COLUMN_GAP = 160;
const ROW_GAP = 40;
const COLUMNS = 3;
const MIN_ZOOM = 0.3;
const MAX_ZOOM = 1.5;

/**
 * Lays the cards out in three columns: the objects other objects link to go
 * down the middle, and the rest go either side in whichever column is
 * shorter, so a line rarely has to pass behind a card. With no links at all,
 * the cards simply fill the three columns.
 */
function placeCards(objects: ObjectNode[], opened: Set<string>): Placed[] {
    const linkedTo = new Set(
        objects.flatMap((node) => node.fields.map((field) => field.links_to)),
    );
    const hasLinks = objects.some((node) => linkedTo.has(node.key));
    const bottoms = Array.from({ length: COLUMNS }, () => 0);

    return objects.map((node) => {
        const links = node.fields.filter((field) => field.links_to !== null);
        const others = node.fields.filter((field) => field.links_to === null);
        const rows =
            links.length +
            (others.length > 0 ? 1 : 0) +
            (opened.has(node.key) ? others.length : 0);
        const height = HEADER_HEIGHT + BOX_PADDING * 2 + rows * ROW_HEIGHT + 6;
        const allowed = !hasLinks
            ? [0, 1, 2]
            : linkedTo.has(node.key)
              ? [1]
              : [0, 2];
        const column = allowed.reduce((shortest, candidate) =>
            bottoms[candidate] < bottoms[shortest] ? candidate : shortest,
        );
        const y = bottoms[column];

        bottoms[column] = y + height + ROW_GAP;

        return {
            node,
            links,
            others,
            column,
            x: column * (CARD_WIDTH + COLUMN_GAP),
            y,
            height,
        };
    });
}

/**
 * The line from a linking field to the object it points at: out of the side
 * of the card nearest the other, and round the outside when one sits above
 * the other.
 */
function linkPath(from: Placed, row: number, to: Placed): string {
    const startY =
        from.y +
        HEADER_HEIGHT +
        BOX_PADDING +
        row * ROW_HEIGHT +
        ROW_HEIGHT / 2;
    const endY = to.y + HEADER_HEIGHT / 2;

    if (from.column === to.column) {
        const edge = from.x + CARD_WIDTH;
        const bulge = Math.min(96, 32 + Math.abs(endY - startY) / 6);

        return `M${edge} ${startY}C${edge + bulge} ${startY} ${edge + bulge} ${endY} ${edge} ${endY}`;
    }

    const leftToRight = to.x > from.x;
    const startX = leftToRight ? from.x + CARD_WIDTH : from.x;
    const endX = leftToRight ? to.x : to.x + CARD_WIDTH;
    const bend = Math.max(48, Math.abs(endX - startX) / 2);
    const out = leftToRight ? bend : -bend;

    return `M${startX} ${startY}C${startX + out} ${startY} ${endX - out} ${endY} ${endX} ${endY}`;
}

/** The view that shows the whole diagram inside a frame of this size. */
function fitView(
    frame: { width: number; height: number },
    cards: Placed[],
): View {
    const width = Math.max(...cards.map((card) => card.x + CARD_WIDTH), 1);
    const height = Math.max(...cards.map((card) => card.y + card.height), 1);
    const zoom = Math.min(
        1,
        Math.max(
            MIN_ZOOM,
            Math.min((frame.width - 96) / width, (frame.height - 96) / height),
        ),
    );

    return {
        zoom,
        x: (frame.width - width * zoom) / 2,
        y: Math.max(48, (frame.height - height * zoom) / 2),
    };
}

/**
 * The team's data model as a diagram: a card for each object listing the
 * fields that link to another object, with a line to that object. Drag to
 * move around and scroll to zoom.
 */
export default function ObjectsOverview({
    objects,
}: {
    objects: ObjectNode[];
}) {
    const [opened, setOpened] = useState<Set<string>>(() => new Set());
    const [frame, setFrame] = useState<HTMLDivElement | null>(null);
    const [size, setSize] = useState({ width: 1200, height: 720 });
    const [moved, setMoved] = useState<View | null>(null);
    const drag = useRef<{ x: number; y: number; view: View } | null>(null);

    const cards = useMemo(() => placeCards(objects, opened), [objects, opened]);
    const byKey = useMemo(
        () => new Map(cards.map((card) => [card.node.key, card])),
        [cards],
    );
    const view = moved ?? fitView(size, cards);

    useEffect(() => {
        if (!frame) {
            return;
        }

        const observer = new ResizeObserver(([entry]) =>
            setSize({
                width: entry.contentRect.width,
                height: entry.contentRect.height,
            }),
        );

        observer.observe(frame);

        return () => observer.disconnect();
    }, [frame]);

    const zoomBy = (factor: number, at?: { x: number; y: number }) => {
        const centre = at ?? { x: size.width / 2, y: size.height / 2 };
        const zoom = Math.min(MAX_ZOOM, Math.max(MIN_ZOOM, view.zoom * factor));
        const scale = zoom / view.zoom;

        setMoved({
            zoom,
            x: centre.x - (centre.x - view.x) * scale,
            y: centre.y - (centre.y - view.y) * scale,
        });
    };

    useEffect(() => {
        if (!frame) {
            return;
        }

        // React listens for the wheel passively, which can't stop the page
        // scrolling underneath, so this one is added by hand.
        const onWheel = (event: WheelEvent) => {
            event.preventDefault();

            const bounds = frame.getBoundingClientRect();

            zoomBy(Math.exp(-event.deltaY * 0.002), {
                x: event.clientX - bounds.left,
                y: event.clientY - bounds.top,
            });
        };

        frame.addEventListener('wheel', onWheel, { passive: false });

        return () => frame.removeEventListener('wheel', onWheel);
    });

    const startDrag = (event: ReactPointerEvent<HTMLDivElement>) => {
        if ((event.target as HTMLElement).closest('a, button')) {
            return;
        }

        event.currentTarget.setPointerCapture(event.pointerId);
        drag.current = { x: event.clientX, y: event.clientY, view };
    };

    const continueDrag = (event: ReactPointerEvent<HTMLDivElement>) => {
        if (!drag.current) {
            return;
        }

        setMoved({
            ...drag.current.view,
            x: drag.current.view.x + event.clientX - drag.current.x,
            y: drag.current.view.y + event.clientY - drag.current.y,
        });
    };

    const toggle = (key: string) => {
        const next = new Set(opened);

        if (!next.delete(key)) {
            next.add(key);
        }

        setOpened(next);
    };

    const dots = 16 * view.zoom;

    return (
        <>
            <Head title="Data model overview" />

            <h1 className="sr-only">Data model overview</h1>

            <div
                ref={setFrame}
                onPointerDown={startDrag}
                onPointerMove={continueDrag}
                onPointerUp={() => (drag.current = null)}
                onPointerCancel={() => (drag.current = null)}
                className="relative min-h-[420px] flex-1 cursor-grab touch-none overflow-hidden bg-[radial-gradient(circle,var(--border-strong)_1px,transparent_1px)] select-none active:cursor-grabbing"
                style={{
                    backgroundSize: `${dots}px ${dots}px`,
                    backgroundPosition: `${view.x}px ${view.y}px`,
                }}
            >
                <div
                    className="absolute top-0 left-0 origin-top-left"
                    style={{
                        transform: `translate(${view.x}px, ${view.y}px) scale(${view.zoom})`,
                    }}
                >
                    <svg
                        aria-hidden
                        className="pointer-events-none absolute top-0 left-0 size-px overflow-visible fill-none stroke-subtle-foreground"
                    >
                        {cards.flatMap((card) =>
                            card.links.map((field, row) => {
                                const target = byKey.get(field.links_to ?? '');

                                return target ? (
                                    <path
                                        key={`${card.node.key}-${field.name}-${field.links_to}`}
                                        d={linkPath(card, row, target)}
                                        strokeWidth="1.25"
                                    />
                                ) : null;
                            }),
                        )}
                    </svg>

                    {cards.map((card) => (
                        <ObjectCard
                            key={card.node.key}
                            card={card}
                            targets={byKey}
                            isOpen={opened.has(card.node.key)}
                            onToggle={() => toggle(card.node.key)}
                        />
                    ))}
                </div>

                <div className="absolute bottom-3 left-3 flex items-center gap-0.5 rounded-md border bg-card p-0.5 shadow-xs">
                    <CanvasButton label="Zoom in" onClick={() => zoomBy(1.25)}>
                        <Plus />
                    </CanvasButton>
                    <CanvasButton label="Zoom out" onClick={() => zoomBy(0.8)}>
                        <Minus />
                    </CanvasButton>
                    <CanvasButton
                        label="Fit the diagram"
                        onClick={() => setMoved(null)}
                    >
                        <Maximize />
                    </CanvasButton>
                </div>
            </div>
        </>
    );
}

ObjectsOverview.layout = {
    breadcrumbs: [
        { title: 'Workspace', href: editTeam() },
        { title: 'Objects', href: edit() },
        { title: 'Overview', href: overview() },
    ],
    column: 'full',
};

function CanvasButton({
    label,
    onClick,
    children,
}: {
    label: string;
    onClick: () => void;
    children: React.ReactNode;
}) {
    return (
        <button
            type="button"
            aria-label={label}
            title={label}
            onClick={onClick}
            className="flex size-6 items-center justify-center rounded-sm text-muted-foreground hover:bg-muted hover:text-foreground [&_svg]:size-3.5"
        >
            {children}
        </button>
    );
}

/**
 * One object: its name, how many records it has and where it comes from,
 * then the fields that link elsewhere. The rest fold away under a count.
 */
function ObjectCard({
    card,
    targets,
    isOpen,
    onToggle,
}: {
    card: Placed;
    targets: Map<string, Placed>;
    isOpen: boolean;
    onToggle: () => void;
}) {
    const { node, links, others } = card;

    return (
        <div
            className="absolute rounded-lg border bg-card shadow-xs"
            style={{
                left: card.x,
                top: card.y,
                width: CARD_WIDTH,
                height: card.height,
            }}
        >
            <div className="flex h-10 items-center gap-1.5 px-2.5 text-[13px]">
                <ObjectGlyph icon={node.icon} hue={node.hue} />
                <Link
                    href={fields(node.key)}
                    className="truncate font-medium hover:underline"
                >
                    {node.label}
                </Link>
                <span className="text-subtle-foreground">
                    · {node.records_count.toLocaleString()}
                </span>
                <span className="ml-auto">
                    <ObjectSource isStandard={node.is_standard} />
                </span>
            </div>

            <div className="mx-1.5 rounded-md border py-1 text-[13px]">
                {links.map((field) => {
                    const target = targets.get(field.links_to ?? '')?.node;

                    return (
                        <div
                            key={`${field.name}-${field.links_to}`}
                            className="flex h-7 items-center gap-2 px-2"
                        >
                            <ObjectGlyph
                                icon={target?.icon ?? null}
                                hue={target?.hue ?? null}
                            />
                            <span className="truncate">{field.name}</span>
                            {target && target.label !== field.name && (
                                <span className="ml-auto truncate text-xs text-subtle-foreground">
                                    {target.label}
                                </span>
                            )}
                        </div>
                    );
                })}

                {others.length > 0 && (
                    <button
                        type="button"
                        aria-expanded={isOpen}
                        onClick={onToggle}
                        className="flex h-7 w-full items-center gap-2 px-2 text-subtle-foreground hover:text-muted-foreground"
                    >
                        <ChevronDown
                            className={cn(
                                'size-4 transition-transform',
                                isOpen && 'rotate-180',
                            )}
                            strokeWidth={1.6}
                        />
                        {others.length}{' '}
                        {others.length === 1 ? 'field' : 'fields'}
                    </button>
                )}

                {isOpen &&
                    others.map((field) => (
                        <div
                            key={field.name}
                            className="flex h-7 items-center px-2 pl-8 text-muted-foreground"
                        >
                            <span className="truncate">{field.name}</span>
                        </div>
                    ))}
            </div>
        </div>
    );
}
