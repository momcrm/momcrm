<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Article\Actions\FindArticle;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Support\Str;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_article')]
#[Description('Get one knowledge base article with its text, without its formatting and pictures. `classification` says who may read it: only `customer` articles are for people outside the team.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetArticleTool extends AbstractTool
{
    /**
     * More than this is more than an app can take in.
     */
    private const int CHARACTERS = 50_000;

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The article id, from `list_articles` or `search`.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'uuid']]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $article = FindArticle::visibleByIdForTeam(Types::string($request->get('id')), $teamId, $person->id);

        if ($article->isNull()) {
            return Response::error(__("There is no such article in this team, or this person can't read it."));
        }

        $text = $article->getBodyText()->toString();

        return Response::structured([
            ...ListArticlesTool::item($article),
            'author' => $article->getAuthor()->toNullableData()?->getName()->toString(),
            'published_at' => $article->getPublishedAt()->toNullableISOString(),
            'last_reviewed_on' => $article->getLastReviewedOn()->toNullableCarbon()?->toDateString(),
            'next_review_on' => $article->getNextReviewOn()->toNullableCarbon()?->toDateString(),
            'text' => Str::substr($text, 0, self::CHARACTERS),
            'is_text_cut_short' => Str::length($text) > self::CHARACTERS,
        ]);
    }
}
