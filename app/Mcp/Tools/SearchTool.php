<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Search\WorkspaceSearch;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('search')]
#[Description('Find anything in the team by name or number: tickets, projects, companies, contacts, leads, deals, articles, invoices and the team\'s own record types. Gives up to five of each kind. It looks at names and titles, not at what tickets and comments say.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class SearchTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('A name, part of a title, or a number such as 123.')->max(200)->required(),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate(['query' => ['required', 'string', 'max:200']]);

        $person = $this->person($request);
        $results = WorkspaceSearch::for((string) $person->current_team_id, $person->id, trim(Types::string($request->get('query'))));

        // People know a customer as a company. Only the code says customer.
        ['customers' => $companies] = $results;
        unset($results['customers']);

        return Response::structured(array_filter(
            ['companies' => $companies, ...$results],
            fn (array $hits): bool => $hits !== [],
        ));
    }
}
