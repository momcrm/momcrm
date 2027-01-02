<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Comment\Actions\FindComments;
use App\Deal\Actions\FindDeal;
use App\Deal\DealListPage;
use App\Lead\Actions\FindLead;
use App\Mcp\WorkspaceNames;
use App\Shared\MorphMapKeyEnum;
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

#[Name('get_deal')]
#[Description('Get one deal with its company, contact, amount, comments, notes and tasks, and the lead it came from.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetDealTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The deal id, from `list_deals` or `search`.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'uuid']]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $deal = FindDeal::byIdForTeam(Types::string($request->get('id')), $teamId);

        if ($deal->isNull()) {
            return Response::error(__('There is no such deal in this team.'));
        }

        $id = $deal->getId()->toString();
        $names = WorkspaceNames::forSales($teamId);
        $lead = FindLead::byIdForTeam($deal->getLeadId()->toNullableString(), $teamId);

        return Response::structured([
            ...ListDealsTool::item(DealListPage::listItem($deal, FindDeal::partyNamesForTeam($teamId, [$deal])), $names),
            ...self::only($deal->toSummary(), ['weighted_amount_in_cents', 'lost_notes', 'updated_at']),
            'lost_reason' => $names->named($deal->getLostReasonId()->toNullableString()),
            'lead' => $lead->isNull() ? null : ['id' => $lead->getId()->toString(), 'name' => $lead->getDisplayName()],
            ...self::tasksAndNotes(MorphMapKeyEnum::Deal, $id, $teamId, $names),
            ...self::comments(FindComments::itemsForDeal($id, $person)),
        ]);
    }
}
