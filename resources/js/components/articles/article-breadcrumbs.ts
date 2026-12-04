import { index, show } from '@/routes/articles';
import { articles as customerArticles } from '@/routes/customers';
import type { ArticleListItem, BreadcrumbItem } from '@/types';

/**
 * Knowledge base › company › article, then any further crumbs. The company,
 * linking to its Articles tab, is left out of articles not written for one.
 */
export function articleBreadcrumbs(
    article: Pick<
        ArticleListItem,
        'id' | 'title' | 'customer_id' | 'customer_name'
    >,
    ...rest: BreadcrumbItem[]
): BreadcrumbItem[] {
    return [
        { title: 'Knowledge base', href: index() },
        ...(article.customer_id
            ? [
                  {
                      title: article.customer_name ?? 'Company',
                      href: customerArticles(article.customer_id),
                  },
              ]
            : []),
        { title: article.title, href: show(article.id) },
        ...rest,
    ];
}
