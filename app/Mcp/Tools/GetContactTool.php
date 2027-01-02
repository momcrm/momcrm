<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Choice\ChoiceListEnum;
use App\Contact\Actions\FindContact;
use App\Customer\Actions\FindCustomer;
use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailPreference\Properties\Email;
use App\Mcp\WorkspaceNames;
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

#[Name('get_contact')]
#[Description('Get one contact with their company, their deals, whether they get invoices and can sign in to the company portal, and whether they want marketing emails.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetContactTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The contact id, from `list_contacts` or `search`.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'uuid']]);

        $teamId = (string) $this->person($request)->current_team_id;
        $contact = FindContact::byIdForTeam(Types::string($request->get('id')), $teamId);

        if ($contact->isNull()) {
            return Response::error(__('There is no such contact in this team.'));
        }

        $email = $contact->getEmail()->toNullableString();
        $companyName = FindCustomer::byIdForTeam($contact->getCustomerId()->toNullableString(), $teamId)->getName()->toNullableString();
        $names = WorkspaceNames::forTeam($teamId, ChoiceListEnum::ContactRole, ChoiceListEnum::DealStatus);

        return Response::structured([
            ...ListContactsTool::item($contact, $companyName, $names),
            'receives_invoices' => $contact->getReceivesInvoices()->toBoolean(),
            'portal_access' => $contact->getPortalAccess()->toBoolean(),
            'portal_last_seen_at' => $contact->getPortalLastSeenAt()->toNullableISOString(),
            'marketing_emails' => FindEmailPreference::statusesForTeam($teamId, [$email])[Email::normalise($email)] ?? null,
            'deals' => array_values(FindDeal::forContact($contact->getId()->toString(), $teamId)->map(fn (Deal $deal): array => [
                'id' => $deal->getId()->toString(),
                'name' => $deal->getDisplayName(),
                'status' => $names->named($deal->getStatusId()->toNullableString()),
                'url' => route('deals.show', $deal->getId()->toString()),
            ])->all()),
            'created_at' => $contact->getCreatedAt()->toNullableISOString(),
        ]);
    }
}
