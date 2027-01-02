<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Choice\ChoiceListEnum;
use App\Customer\Actions\FindCustomer;
use App\Customer\CustomerWorkspace;
use App\Invoice\Actions\FindInvoice;
use App\Mcp\WorkspaceNames;
use App\Payment\Actions\FindPayment;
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

#[Name('get_company')]
#[Description('Get one company with its details, what it owes and how many of each record it has. `list_company_records` gives its locations, assets, services and contracts. For its contacts, tickets, projects, deals, invoices and articles, use their own list with its `company_id`.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class GetCompanyTool extends AbstractTool
{
    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->string()->description('The company id, from `list_companies` or `search`.')->required(),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate(['id' => ['required', 'uuid']]);

        $person = $this->person($request);
        $teamId = (string) $person->current_team_id;
        $id = Types::string($request->get('id'));

        if (FindCustomer::byIdForTeam($id, $teamId)->isNull()) {
            return Response::error(__('There is no such company in this team.'));
        }

        return Response::structured(self::details(CustomerWorkspace::forUser($person->id, $teamId, $id)));
    }

    /**
     * @return array<string, mixed>
     */
    private static function details(CustomerWorkspace $workspace): array
    {
        $company = $workspace->customer->toSummary();
        $id = $workspace->customerId();
        $balance = FindInvoice::balancesForCustomers($workspace->teamId, [$id])[$id] ?? null;

        return [
            ...self::only($company, ['id', 'number', 'name', 'status', 'email', 'phone', 'website', 'tax_id_label', 'tax_id', 'billing_type', 'days_to_pay', 'currency', 'notes']),
            'type' => WorkspaceNames::forTeam($workspace->teamId, ChoiceListEnum::CustomerType)->named($workspace->customer->getTypeId()->toNullableString()),
            'owes_in_cents' => $balance['balance_in_cents'] ?? 0,
            'overdue_in_cents' => $balance['overdue_in_cents'] ?? 0,
            'credit_in_cents' => FindPayment::creditForCustomers($workspace->teamId, [$id])[$id] ?? 0,
            'counts' => self::counts($workspace),
            'url' => route('customers.show', $id),
        ];
    }

    /**
     * How many of each record there are, as far as an app can look them up.
     *
     * @return array<string, int>
     */
    private static function counts(CustomerWorkspace $workspace): array
    {
        $counts = $workspace->counts();

        return [
            'open_tickets' => $counts['tickets'],
            'projects' => $counts['projects'],
            'contacts' => $counts['contacts'],
            'locations' => $counts['locations'],
            'assets' => $counts['assets'],
            'services' => $counts['services'],
            'contracts' => $counts['contracts'],
            'deals' => $counts['deals'],
            'invoices' => $counts['invoices'],
            'articles' => $counts['articles'],
        ];
    }
}
