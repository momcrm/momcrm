import {
    BookOpen,
    Box,
    Briefcase,
    Building2,
    CalendarDays,
    FileText,
    Flag,
    KeyRound,
    LayoutGrid,
    MapPin,
    Monitor,
    Package,
    Receipt,
    Shield,
    Handshake,
    Target,
    Ticket,
    Truck,
    UsersRound,
    Wrench,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import { hueStyle } from '@/lib/colors';
import { cn } from '@/lib/utils';

/**
 * Icons a custom object can pick, by the name stored on it.
 */
export const objectIcons: Record<string, LucideIcon> = {
    box: Box,
    package: Package,
    truck: Truck,
    key: KeyRound,
    file: FileText,
    building: Building2,
    wrench: Wrench,
    monitor: Monitor,
    people: UsersRound,
    calendar: CalendarDays,
    shield: Shield,
    book: BookOpen,
    briefcase: Briefcase,
    ticket: Ticket,
    pin: MapPin,
    receipt: Receipt,
    flag: Flag,
    handshake: Handshake,
    target: Target,
};

/**
 * A custom object's icon on a square of its colour.
 */
export function ObjectIcon({
    icon,
    hue,
    size = 'md',
}: {
    icon: string | null;
    hue: number | null;
    size?: 'sm' | 'md' | 'lg';
}) {
    const Icon = objectIcons[icon ?? 'box'] ?? Box;

    return (
        <span
            aria-hidden
            className={cn(
                'hue-dot',
                'inline-flex shrink-0 items-center justify-center rounded-md text-white',
                size === 'sm' && 'size-4 rounded-[4px] [&>svg]:size-2.5',
                size === 'md' && 'size-7 [&>svg]:size-3.5',
                size === 'lg' && 'size-9 rounded-lg [&>svg]:size-4.5',
            )}
            style={hueStyle(hue)}
        >
            <Icon />
        </span>
    );
}

/**
 * An object's icon on its own, in the object's colour: how a table or a
 * diagram names an object without the weight of a filled square.
 */
export function ObjectGlyph({
    icon,
    hue,
    className,
}: {
    icon: string | null;
    hue: number | null;
    className?: string;
}) {
    const Icon = objectIcons[icon ?? 'box'] ?? Box;

    return (
        <Icon
            aria-hidden
            strokeWidth={1.6}
            className={cn(
                'size-4 shrink-0',
                hue !== null && 'hue-text',
                className,
            )}
            style={hue === null ? undefined : hueStyle(hue)}
        />
    );
}

/**
 * Where an object comes from: built into the app, or defined by the team.
 */
export function ObjectSource({ isStandard }: { isStandard: boolean }) {
    return (
        <span className="inline-flex items-center gap-1 text-xs whitespace-nowrap text-muted-foreground">
            {isStandard ? (
                <span className="flex size-3.5 items-center justify-center rounded-[4px] bg-primary text-primary-foreground">
                    <LayoutGrid className="size-2.5" strokeWidth={2.5} />
                </span>
            ) : (
                <span
                    className="flex size-3.5 items-center justify-center rounded-[4px] hue-soft text-[9px] leading-none font-semibold"
                    style={hueStyle(60)}
                >
                    C
                </span>
            )}
            {isStandard ? 'Standard' : 'Custom'}
        </span>
    );
}
