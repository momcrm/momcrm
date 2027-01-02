<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Lead\FormRequests\StoreLeadFormRequest;
use App\Lead\LeadEmployeesEnum;
use App\Mcp\WorkspaceNames;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('create_lead')]
#[Description('Add a lead: a person or organisation that may become a customer. Check with `list_leads` that they aren\'t there yet. If they match a running email sequence, it starts emailing them.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class CreateLeadTool extends AbstractChangeTool
{
    /**
     * What the form calls each of them.
     *
     * @var array<string, string>
     */
    private const array FIELDS = [
        'first_name' => 'first_name',
        'last_name' => 'last_name',
        'organization' => 'organization',
        'email' => 'email',
        'phone' => 'phone',
        'mobile_phone' => 'mobile_phone',
        'job_title' => 'job_title',
        'website' => 'website',
        'industry' => 'industry',
        'employees' => 'employees',
        'annual_revenue_in_cents' => 'annual_revenue_in_cents',
        'status_id' => 'status_id',
        'source_id' => 'source_id',
        'owner_id' => 'owner_id',
    ];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'first_name' => $schema->string()->max(255)->description('Needed unless `organization` is given.'),
            'last_name' => $schema->string()->max(255),
            'organization' => $schema->string()->max(255),
            'email' => $schema->string(),
            'phone' => $schema->string(),
            'mobile_phone' => $schema->string(),
            'job_title' => $schema->string(),
            'website' => $schema->string()->description('The full address, starting with https://.'),
            'industry' => $schema->string(),
            'employees' => $schema->string()->enum(array_column(LeadEmployeesEnum::cases(), 'value')),
            'annual_revenue_in_cents' => $schema->integer()->min(0),
            'status_id' => $schema->string()->description('A lead status id.'),
            'source_id' => $schema->string()->description('A lead source id.'),
            'owner_id' => $schema->string()->description('A member\'s id, or `me` for the person you work for.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function change(Request $request, UserEloquentModel $person): array
    {
        $lead = self::filledIn(StoreLeadFormRequest::class, $person, self::sent($request, $person, self::FIELDS))->save();

        return ListLeadsTool::item($lead, WorkspaceNames::forSales((string) $person->current_team_id));
    }
}
