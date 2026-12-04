import { Link, router } from '@inertiajs/react';
import { MoreHorizontal, Pencil, Trash2 } from 'lucide-react';
import { useMemo } from 'react';
import {
    ArticleStatusPill,
    ClassificationBadge,
} from '@/components/articles/article-badges';
import DataTable, {
    dataTableColumns,
    withoutColumn,
} from '@/components/data-table';
import { LabelChips } from '@/components/labels';
import SoftBadge from '@/components/soft-badge';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuItem,
    DropdownMenuSeparator,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import type { DataTableSort } from '@/components/data-table';
import { timeAgo } from '@/lib/format';
import { edit, show } from '@/routes/articles';
import type { ArticleCategory, ArticleListItem } from '@/types';

const column = dataTableColumns<ArticleListItem>();

export type ArticleRowActions = {
    canEdit: boolean;
    canDelete: boolean;
    onDelete: (article: ArticleListItem) => void;
};

/**
 * A row's "⋯" menu: edit the article (unless archived) or delete it. Clicks stop here so they
 * don't also open the row.
 */
function ArticleRowMenu({
    article,
    actions,
}: {
    article: ArticleListItem;
    actions: ArticleRowActions;
}) {
    const canEdit = actions.canEdit && !article.is_archived;

    if (!canEdit && !actions.canDelete) {
        return null;
    }

    return (
        <div onClick={(event) => event.stopPropagation()}>
            <DropdownMenu>
                <DropdownMenuTrigger asChild>
                    <Button
                        variant="ghost"
                        size="icon-sm"
                        aria-label={`Actions for ${article.title}`}
                    >
                        <MoreHorizontal />
                    </Button>
                </DropdownMenuTrigger>
                <DropdownMenuContent align="end">
                    {canEdit && (
                        <DropdownMenuItem asChild>
                            <Link href={edit.url(article.id)}>
                                <Pencil />
                                Edit
                            </Link>
                        </DropdownMenuItem>
                    )}
                    {canEdit && actions.canDelete && <DropdownMenuSeparator />}
                    {actions.canDelete && (
                        <DropdownMenuItem
                            variant="destructive"
                            onSelect={() => actions.onDelete(article)}
                        >
                            <Trash2 />
                            Delete…
                        </DropdownMenuItem>
                    )}
                </DropdownMenuContent>
            </DropdownMenu>
        </div>
    );
}

function buildColumns(
    categoryPaths: Map<string, string>,
    actions?: ArticleRowActions,
) {
    const hasActions = Boolean(actions?.canEdit || actions?.canDelete);

    return column.columns([
        column.accessor('title', {
            header: 'Title',
            enableSorting: true,
            cell: (info) => (
                <span className="flex min-w-0 flex-col">
                    <span className="flex min-w-0 items-center gap-2">
                        <span className="truncate font-medium">
                            {info.getValue()}
                        </span>
                        <ClassificationBadge
                            classification={info.row.original.classification}
                        />
                    </span>
                    {info.row.original.summary && (
                        <span className="truncate text-xs text-muted-foreground">
                            {info.row.original.summary}
                        </span>
                    )}
                    <LabelChips
                        labels={info.row.original.labels}
                        className="mt-1"
                    />
                </span>
            ),
        }),
        column.accessor(
            (article) =>
                article.category_id
                    ? categoryPaths.get(article.category_id)
                    : undefined,
            {
                id: 'category',
                header: 'Category',
                meta: { className: 'hidden lg:table-cell w-48' },
                cell: (info) => (
                    <span className="truncate text-muted-foreground">
                        {info.getValue() ?? '—'}
                    </span>
                ),
            },
        ),
        column.accessor('status', {
            header: 'Status',
            meta: { className: 'w-28' },
            cell: (info) => (
                <span className="flex flex-col items-start gap-1">
                    <ArticleStatusPill
                        status={info.getValue()}
                        isArchived={info.row.original.is_archived}
                    />
                    {info.row.original.is_review_due && (
                        <SoftBadge tone="warning">Review due</SoftBadge>
                    )}
                </span>
            ),
        }),
        column.accessor('author_name', {
            header: 'Author',
            meta: { className: 'hidden md:table-cell w-40' },
            cell: (info) => (
                <span className="truncate text-muted-foreground">
                    {info.getValue() ?? '—'}
                </span>
            ),
        }),
        column.accessor('updated_at', {
            id: 'updated',
            header: 'Updated',
            enableSorting: true,
            meta: { className: 'hidden sm:table-cell w-32' },
            cell: (info) => (
                <span className="text-muted-foreground">
                    {timeAgo(info.getValue())}
                </span>
            ),
        }),
        ...(actions && hasActions
            ? [
                  column.display({
                      id: 'actions',
                      meta: { className: 'w-10 text-right' },
                      cell: (info) => (
                          <ArticleRowMenu
                              article={info.row.original}
                              actions={actions}
                          />
                      ),
                  }),
              ]
            : []),
    ]);
}

/**
 * Articles in a dense table; a row opens the article. With `actions`, each row
 * gets a "⋯" menu to edit or delete it.
 */
export default function ArticleTable({
    articles,
    categories,
    showsCustomer = true,
    sort,
    onSortChange,
    actions,
}: {
    articles: ArticleListItem[];
    categories: ArticleCategory[];
    /** Off on a customer's own tab. */
    showsCustomer?: boolean;
    sort: DataTableSort;
    onSortChange: (sort: DataTableSort) => void;
    actions?: ArticleRowActions;
}) {
    const columns = useMemo(() => {
        const all = buildColumns(
            new Map(categories.map((category) => [category.id, category.path])),
            actions,
        );

        return showsCustomer ? all : withoutColumn(all, 'customer');
    }, [categories, showsCustomer, actions]);

    return (
        <DataTable
            columns={columns}
            data={articles}
            getRowId={(article) => article.id}
            sort={sort}
            onSortChange={onSortChange}
            onRowClick={(article) => router.visit(show.url(article.id))}
        />
    );
}
