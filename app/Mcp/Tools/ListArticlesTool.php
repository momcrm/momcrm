<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Article\Actions\FindArticle;
use App\Article\Article;
use App\Article\ArticleStatusEnum;
use App\ArticleCategory\Actions\FindArticleCategory;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_articles')]
#[Description('List the knowledge base articles this person can read, 25 at a time, newest change first unless told otherwise. `query` looks at what they say too, so use it to find how something is done. Every filter is optional. Leaves out archived articles unless `status` is archived.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListArticlesTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Words in the title, summary or text, exactly as written.'),
            'status' => $schema->string()->enum(self::statuses()),
            'category_id' => $schema->string()->description('An article category id. Includes the categories under it.'),
            'label_id' => $schema->string(),
            'company_id' => $schema->string(),
            'sort' => $schema->string()->enum(FindArticle::SORTS)->description('Defaults to updated.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Defaults to desc.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::in(self::statuses())],
            'category_id' => ['nullable', 'uuid'],
            'label_id' => ['nullable', 'uuid'],
            'company_id' => ['nullable', 'uuid'],
            'sort' => ['nullable', Rule::in(FindArticle::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => self::PAGE_RULES,
        ]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $categoryId = Types::nullableString($request->get('category_id'));
        $articles = FindArticle::paginateVisible(
            $teamId,
            $person->id,
            search: Types::nullableString($request->get('query')),
            status: Types::nullableString($request->get('status')),
            categoryIds: $categoryId === null ? null : FindArticleCategory::listForTeam($teamId)->withDescendantIds($categoryId),
            labelId: Types::nullableString($request->get('label_id')),
            customerId: Types::nullableString($request->get('company_id')),
            sort: Types::nullableString($request->get('sort')) ?? 'updated',
            direction: self::directionAskedFor($request, 'desc'),
            perPage: self::PER_PAGE,
            page: self::pageAskedFor($request),
        );

        return self::listing('articles', $articles, self::item(...));
    }

    /**
     * @return array<string, mixed>
     */
    public static function item(Article $article): array
    {
        $summary = $article->toSummary();

        return [
            ...self::only($summary, ['id', 'title', 'summary', 'status', 'classification', 'version', 'category_id', 'is_review_due', 'is_archived', 'updated_at']),
            'company' => self::linked($article->getCustomerId()->toNullableString(), $article->getCustomer()->toNullableData()?->getName()->toString()),
            'labels' => array_column($article->getLabels()->toDataCollection()->toTags(), 'name'),
            'url' => route('articles.show', $article->getId()->toString()),
        ];
    }

    /**
     * @return list<string>
     */
    private static function statuses(): array
    {
        return [...array_column(ArticleStatusEnum::cases(), 'value'), FindArticle::ARCHIVED];
    }
}
