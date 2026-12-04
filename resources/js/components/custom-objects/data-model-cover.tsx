import { Link } from '@inertiajs/react';
import { Box, Play, Tag } from 'lucide-react';
import {
    ObjectGlyph,
    ObjectSource,
} from '@/components/custom-objects/object-icon';
import { cn } from '@/lib/utils';
import { overview } from '@/routes/custom-objects';

export type CoverObject = {
    label: string;
    icon: string | null;
    hue: number | null;
    isStandard: boolean;
    fields: number;
    records: number;
};

/** Where the four cards sit on the 694px-wide stage. */
const places = [
    'top-[-16px] left-[56px]',
    'top-[-16px] left-[295px]',
    'top-[81px] left-[481px]',
    'top-[127px] left-[56px]',
];

/**
 * The picture above the list of objects: a corner of the team's data model,
 * drawn from four of its objects, with a button that opens the whole diagram.
 */
export function DataModelCover({ objects }: { objects: CoverObject[] }) {
    return (
        <div className="relative h-[152px] overflow-hidden rounded-md border bg-card">
            <div
                aria-hidden
                className="absolute inset-y-0 left-1/2 w-[694px] -translate-x-1/2 bg-[radial-gradient(circle,var(--border-strong)_0.75px,transparent_0.75px)] bg-size-[12px_12px]"
            >
                <svg
                    viewBox="0 0 694 150"
                    className="absolute inset-0 size-full fill-none stroke-border-strong"
                >
                    <path d="M222 11h14a6 6 0 0 1 6 6v20a6 6 0 0 1-6 6h-14M222 27h73" />
                    <path d="M461 27h98a6 6 0 0 1 6 6v48M549 81V67a6 6 0 0 1 6-6h20a6 6 0 0 1 6 6v14" />
                    <path d="M139 70v57M123 127v-13a6 6 0 0 1 6-6h20a6 6 0 0 1 6 6v13" />
                    <path d="M382 70v80" />
                    <g className="fill-border-strong stroke-none">
                        {[
                            [222, 11],
                            [222, 27],
                            [222, 43],
                            [295, 27],
                            [461, 27],
                            [549, 81],
                            [565, 81],
                            [581, 81],
                            [139, 70],
                            [123, 127],
                            [139, 127],
                            [155, 127],
                            [382, 70],
                        ].map(([x, y]) => (
                            <circle key={`${x}-${y}`} cx={x} cy={y} r="2" />
                        ))}
                    </g>
                </svg>

                {objects.slice(0, places.length).map((object, index) => (
                    <div
                        key={object.label}
                        className={cn(
                            'absolute w-[166px] rounded-md border bg-card p-1 shadow-xs',
                            places[index],
                        )}
                    >
                        <div className="flex h-6 items-center gap-1 px-1 text-[11px] font-medium">
                            <ObjectGlyph
                                icon={object.icon}
                                hue={object.hue}
                                className="size-3"
                            />
                            <span className="truncate">{object.label}</span>
                            <span className="font-normal text-subtle-foreground">
                                · {object.records.toLocaleString()}
                            </span>
                        </div>
                        <div className="space-y-1 rounded-sm border px-1.5 py-1 text-[11px]">
                            <div className="flex h-5 items-center gap-2">
                                <Box className="size-3 text-subtle-foreground" />
                                <ObjectSource isStandard={object.isStandard} />
                            </div>
                            <div className="flex h-5 items-center gap-2">
                                <Tag className="size-3 text-subtle-foreground" />
                                {object.fields} fields
                            </div>
                        </div>
                    </div>
                ))}
            </div>

            <div className="absolute inset-0 flex items-center justify-center">
                <Link
                    href={overview()}
                    aria-label="Open the data model diagram"
                    className="flex size-11 items-center justify-center rounded-full bg-card text-subtle-foreground shadow-[2px_4px_16px_rgb(0_0_0/0.16),0_2px_4px_rgb(0_0_0/0.08)] transition-transform hover:scale-105 hover:text-muted-foreground dark:border"
                >
                    <Play className="size-4" strokeWidth={1.6} />
                </Link>
            </div>
        </div>
    );
}
