import type { ReactNode } from 'react';
import type { BreadcrumbItem } from '@/types/navigation';

export type AppLayoutProps = {
    children: ReactNode;
    breadcrumbs?: BreadcrumbItem[];
    /** The page's name, shown in the middle of the bar above it. */
    title?: string;
    /** An object's icon and colour, shown before the page's name. */
    titleIcon?: TitleIcon;
};

/** The icon before a page's name: one of the object icons, in a hue. */
export type TitleIcon = { icon: string | null; hue: number | null };

export type AppVariant = 'header' | 'sidebar';

export type FlashToast = {
    type: 'success' | 'info' | 'warning' | 'error';
    message: string;
};

export type AuthLayoutProps = {
    children?: ReactNode;
    name?: string;
    title?: string;
    description?: string;
};

/**
 * A colour with meaning, shared by status pills and soft badges.
 */
export type Tone =
    | 'neutral'
    | 'primary'
    | 'info'
    | 'success'
    | 'warning'
    | 'destructive';
