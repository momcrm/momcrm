<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Lead\Actions\FindLead;
use App\Lead\Lead;
use App\Lead\LeadListFilters;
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

#[Name('list_leads')]
#[Description('List the team\'s leads, 25 at a time, newest first unless told otherwise. Every filter is optional and they narrow each other. Leaves out leads that became deals unless `converted` says otherwise.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListLeadsTool extends AbstractTool
{
    /**
     * @var list<string>
     */
    private const array SORTS = ['created_at', 'updated_at', 'name', 'status'];

    /**
     * @var list<string>
     */
    private const array CONVERTED = [LeadListFilters::CONVERTED_ONLY, LeadListFilters::CONVERTED_TOO];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Part of their name, email address or organisation.'),
            'status_id' => $schema->string()->description('A lead status id.'),
            'source_id' => $schema->string()->description('A lead source id.'),
            'owner' => $schema->string()->description("A member's id, `me` for the person you work for, or `none` for leads nobody owns."),
            'converted' => $schema->string()->enum(self::CONVERTED)->description('`only` leads that became deals, or `all` leads.'),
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
            'owner' => ['nullable', self::idOr('me', LeadListFilters::NOBODY)],
            'converted' => ['nullable', Rule::in(self::CONVERTED)],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => self::PAGE_RULES,
        ]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $owner = Types::nullableString($request->get('owner'));
        $names = WorkspaceNames::forSales($teamId);
        $leads = FindLead::paginateForTeam(
            $teamId,
            new LeadListFilters(
                search: Types::nullableString($request->get('query')),
                statusId: Types::nullableString($request->get('status_id')),
                sourceId: Types::nullableString($request->get('source_id')),
                ownerId: $owner === 'me' ? $person->id : $owner,
                converted: Types::nullableString($request->get('converted')),
            ),
            Types::nullableString($request->get('sort')) ?? 'created_at',
            self::directionAskedFor($request, 'desc'),
            self::PER_PAGE,
            self::pageAskedFor($request),
        );

        return self::listing('leads', $leads, fn (Lead $lead): array => self::item($lead, $names));
    }

    /**
     * @return array<string, mixed>
     */
    public static function item(Lead $lead, WorkspaceNames $names): array
    {
        return [
            ...self::only($lead->toSummary(), ['id', 'name', 'email', 'phone', 'mobile_phone', 'job_title', 'organization', 'converted_at', 'created_at']),
            'status' => $names->named($lead->getStatusId()->toNullableString()),
            'source' => $names->named($lead->getSourceId()->toNullableString()),
            'owner' => $names->named($lead->getOwnerId()->toNullableString()),
            'url' => route('leads.show', $lead->getId()->toString()),
        ];
    }
}
