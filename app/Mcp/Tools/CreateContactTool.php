<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Choice\ChoiceListEnum;
use App\Contact\FormRequests\StoreContactFormRequest;
use App\Customer\Actions\FindCustomer;
use App\Mcp\WorkspaceNames;
use App\User\UserEloquentModel;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;

#[Name('create_contact')]
#[Description('Add someone who works at a company. Check with `list_contacts` that they aren\'t there yet. They can\'t sign in to the company portal and get no invoices until someone in the team turns that on. If they match a running email sequence, it starts emailing them.')]
#[IsDestructive(false)]
#[IsOpenWorld(false)]
final class CreateContactTool extends AbstractChangeTool
{
    /**
     * What the form calls each of them.
     *
     * @var array<string, string>
     */
    private const array FIELDS = [
        'company_id' => 'customer_id',
        'first_name' => 'first_name',
        'last_name' => 'last_name',
        'email' => 'email',
        'position' => 'position',
        'work_phone' => 'work_phone',
        'mobile_phone' => 'mobile_phone',
        'role_id' => 'contact_role_id',
    ];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'company_id' => $schema->string()->required(),
            'first_name' => $schema->string()->max(255)->required(),
            'last_name' => $schema->string()->max(255),
            'email' => $schema->string(),
            'position' => $schema->string()->description('Their job title.'),
            'work_phone' => $schema->string(),
            'mobile_phone' => $schema->string(),
            'role_id' => $schema->string()->description('A contact role id.'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    protected function change(Request $request, UserEloquentModel $person): array
    {
        $contact = self::filledIn(StoreContactFormRequest::class, $person, [
            ...self::sent($request, $person, self::FIELDS),
            'portal_access' => false,
            'receives_invoices' => false,
            'is_primary' => false,
        ])->save();
        $teamId = (string) $person->current_team_id;
        $company = FindCustomer::byIdForTeam($contact->getCustomerId()->toString(), $teamId);

        return ListContactsTool::item($contact, $company->getName()->toString(), WorkspaceNames::forTeam($teamId, ChoiceListEnum::ContactRole));
    }
}
