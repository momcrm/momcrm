<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\DealListFilters;
use App\Deal\DealListPage;
use App\Mcp\WorkspaceNames;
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

#[Name('list_deals')]
#[Description('List the team\'s deals, 25 at a time, newest first unless told otherwise. Every filter is optional and they narrow each other.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListDealsTool extends AbstractTool
{
    /**
     * @var list<string>
     */
    private const array SORTS = ['created_at', 'updated_at', 'name', 'status', 'amount', 'expected_close_on'];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Part of the deal\'s name, or of its company\'s or contact\'s.'),
            'status_id' => $schema->string()->description('A deal status id.'),
            'source_id' => $schema->string()->description('A lead source id.'),
            'company_id' => $schema->string(),
            'owner' => $schema->string()->description("A member's id, `me` for the person you work for, or `none` for deals nobody owns."),
            'sort' => $schema->string()->enum(self::SORTS)->description('Defaults to created_at.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Defaults to desc.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'status_id' => ['nullable', 'uuid'],
            'source_id' => ['nullable', 'uuid'],
            'company_id' => ['nullable', 'uuid'],
            'owner' => ['nullable', self::idOr('me', DealListFilters::NOBODY)],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => self::PAGE_RULES,
        ]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $owner = Types::nullableString($request->get('owner'));
        $names = WorkspaceNames::forSales($teamId);
        $deals = FindDeal::paginateForTeam(
            $teamId,
            new DealListFilters(
                search: Types::nullableString($request->get('query')),
                statusId: Types::nullableString($request->get('status_id')),
                sourceId: Types::nullableString($request->get('source_id')),
                customerId: Types::nullableString($request->get('company_id')),
                ownerId: $owner === 'me' ? $person->id : $owner,
            ),
            Types::nullableString($request->get('sort')) ?? 'created_at',
            self::directionAskedFor($request, 'desc'),
            self::PER_PAGE,
            self::pageAskedFor($request),
        );
        $parties = FindDeal::partyNamesForTeam($teamId, $deals->items());

        return self::listing('deals', $deals, fn (Deal $deal): array => self::item(DealListPage::listItem($deal, $parties), $names));
    }

    /**
     * @param  array<string, mixed>  $deal  As DealListPage::listItem() gives it.
     * @return array<string, mixed>
     */
    public static function item(array $deal, WorkspaceNames $names): array
    {
        return [
            ...self::only($deal, ['id', 'name', 'amount_in_cents', 'currency', 'probability', 'expected_close_on', 'closed_on', 'created_at']),
            'status' => $names->named(Types::nullableString($deal['status_id'])),
            'source' => $names->named(Types::nullableString($deal['source_id'])),
            'owner' => $names->named(Types::nullableString($deal['owner_id'])),
            'company' => self::linked(Types::nullableString($deal['customer_id']), Types::nullableString($deal['customer_name'])),
            'contact' => self::linked(Types::nullableString($deal['contact_id']), Types::nullableString($deal['contact_name'])),
            'url' => route('deals.show', Types::string($deal['id'])),
        ];
    }
}
