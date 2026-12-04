<?php

declare(strict_types=1);

namespace App\Article\Controllers;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Article\Actions\FindArticle;
use App\Article\Article;
use App\Article\Exceptions\CouldNotFindArticle;
use App\ArticleCategory\Actions\FindArticleCategory;
use App\ArticleLink\Actions\FindArticleLink;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ShowArticleController
{
    /**
     * @throws CouldNotFindArticle
     */
    public function __invoke(Request $request, string $article): Response
    {
        $teamId = (string) $request->user()?->current_team_id;
        $userId = (string) $request->user()?->id;
        $found = FindArticle::visibleByIdForTeam($article, $teamId, $userId);

        if ($found->isNull()) {
            throw CouldNotFindArticle::notFound();
        }

        return Inertia::render('articles/show', [
            'article' => $found->toDetail(),
            'categoryPath' => self::categoryPath($found),
            'linkedTo' => FindArticleLink::recordsFor($found),
            'customFieldLabels' => CustomFieldRelationLabels::for($teamId, CustomFieldTargetEnum::Article, $found->getCustomFields()->toValues()),
            'linkedRecords' => FindLinkedRecords::to($teamId, $userId, CustomFieldRelationEnum::Article, $found->getId()->toString()),
            'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Article, $found),
        ]);
    }

    /**
     * The article's category with the ones above it, e.g. "Networking › Routers".
     */
    private static function categoryPath(Article $article): ?string
    {
        $categoryId = $article->getCategoryId()->toNullableString();

        if ($categoryId === null) {
            return null;
        }

        foreach (FindArticleCategory::listForTeam($article->getTeamId()->toString())->toSummaries() as $category) {
            if ($category['id'] === $categoryId) {
                return $category['path'];
            }
        }

        return null;
    }
}
