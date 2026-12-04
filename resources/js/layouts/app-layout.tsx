import AppLayoutTemplate from '@/layouts/app/app-sidebar-layout';
import type { BreadcrumbItem, TitleIcon } from '@/types';

export default function AppLayout({
    breadcrumbs = [],
    title,
    titleIcon,
    children,
}: {
    breadcrumbs?: BreadcrumbItem[];
    /** The page's name, shown in the middle of the bar above it. */
    title?: string;
    /** An object's icon and colour, shown before the page's name. */
    titleIcon?: TitleIcon;
    children: React.ReactNode;
}) {
    return (
        <AppLayoutTemplate
            breadcrumbs={breadcrumbs}
            title={title}
            titleIcon={titleIcon}
        >
            {children}
        </AppLayoutTemplate>
    );
}
