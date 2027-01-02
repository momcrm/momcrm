<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Comment\Actions\FindComments;
use App\Deal\Actions\FindDeal;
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

#[Name('get_lead')]
#[Description('Get one lead with its details, comments, notes and tasks, and the deal it became.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetLeadTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The lead id, from `list_leads` or `search`.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'uuid']]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $lead = FindLead::byIdForTeam(Types::string($request->get('id')), $teamId);

        if ($lead->isNull()) {
            return Response::error(__('There is no such lead in this team.'));
        }

        $id = $lead->getId()->toString();
        $names = WorkspaceNames::forSales($teamId);
        $deal = FindDeal::forLead($id, $teamId);

        return Response::structured([
            ...ListLeadsTool::item($lead, $names),
            ...self::only($lead->toSummary(), ['website', 'industry', 'employees', 'annual_revenue_in_cents', 'lost_notes', 'updated_at']),
            'lost_reason' => $names->named($lead->getLostReasonId()->toNullableString()),
            'deal' => $deal->isNull() ? null : ['id' => $deal->getId()->toString(), 'name' => $deal->getDisplayName()],
            ...self::tasksAndNotes(MorphMapKeyEnum::Lead, $id, $teamId, $names),
            ...self::comments(FindComments::itemsForLead($id, $person)),
        ]);
    }
}
