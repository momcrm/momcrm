<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\ArticleCategory\Actions\FindArticleCategory;
use App\Choice\Actions\FindChoice;
use App\Choice\Choice;
use App\Choice\ChoiceListEnum;
use App\Group\Actions\FindGroup;
use App\Team\Actions\FindTeam;
use App\TeamUser\Actions\FindTeamMembers;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_workspace')]
#[Description('Get the team this connection works in and who it works for, with the ids other tools take: members, groups, labels, and the statuses, types, sources and categories of its tickets, companies, contacts, leads, deals and articles. Call it once, before anything else.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetWorkspaceTool extends AbstractTool
{
    public function handle(Request $request): ResponseFactory
    {
        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;

        return Response::structured([
            'team' => [
                'id' => $teamId,
                'name' => FindTeam::byId($teamId)->getName()->toString(),
            ],
            'you_work_for' => ['id' => $person->id, 'name' => $person->name],
            'members' => FindTeamMembers::optionsForTeam($teamId)->values()->all(),
            'groups' => FindGroup::optionsForTeam($teamId)
                ->map(fn (array $group): array => ['id' => $group['id'], 'name' => $group['name']])
                ->values()
                ->all(),
            'ticket_statuses' => self::choices($teamId, ChoiceListEnum::TicketStatus),
            'ticket_priorities' => self::choices($teamId, ChoiceListEnum::TicketPriority),
            'ticket_types' => self::choices($teamId, ChoiceListEnum::TicketType),
            'labels' => self::choices($teamId, ChoiceListEnum::Label),
            'company_types' => self::choices($teamId, ChoiceListEnum::CustomerType),
            'contact_roles' => self::choices($teamId, ChoiceListEnum::ContactRole),
            'lead_statuses' => self::choices($teamId, ChoiceListEnum::LeadStatus),
            'deal_statuses' => self::choices($teamId, ChoiceListEnum::DealStatus),
            'lead_sources' => self::choices($teamId, ChoiceListEnum::LeadSource),
            'article_categories' => array_map(
                fn (array $category): array => ['id' => $category['id'], 'name' => $category['path']],
                FindArticleCategory::listForTeam($teamId)->toSummaries(),
            ),
        ]);
    }

    /**
     * One of the team's lists in its own order. A status also says whether it
     * counts as open or closed.
     *
     * @return list<array{id: string, name: string, category?: string, is_default?: bool}>
     */
    private static function choices(string $teamId, ChoiceListEnum $list): array
    {
        return array_values(FindChoice::listForTeam($teamId, $list)
            ->map(fn (Choice $choice): array => [
                'id' => $choice->getId()->toString(),
                'name' => $choice->getName()->toString(),
                ...($choice->getCategory()->isNull() ? [] : ['category' => $choice->getCategory()->toString()]),
                ...($choice->getIsDefault()->toBoolean() ? ['is_default' => true] : []),
            ])
            ->all());
    }
}
