<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Choice\ChoiceListEnum;
use App\Customer\Actions\FindCustomer;
use App\Customer\Customer;
use App\Customer\CustomerBillingTypeEnum;
use App\Customer\CustomerStatusEnum;
use App\Invoice\Actions\FindInvoice;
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

#[Name('list_companies')]
#[Description('List the team\'s companies, 25 at a time, by name unless told otherwise, with what each owes. Every filter is optional and they narrow each other.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListCompaniesTool extends AbstractTool
{
    /**
     * @var list<string>
     */
    private const array SORTS = ['name', 'number', 'created_at', 'updated_at'];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->max(200)->description('Part of the name.'),
            'status' => $schema->string()->enum(array_column(CustomerStatusEnum::cases(), 'value')),
            'type_id' => $schema->string()->description('A company type id.'),
            'billing_type' => $schema->string()->enum(array_column(CustomerBillingTypeEnum::cases(), 'value')),
            'sort' => $schema->string()->enum(self::SORTS)->description('Defaults to name.'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->description('Defaults to asc.'),
            'page' => $schema->integer()->min(1),
        ];
    }

    public function handle(Request $request): ResponseFactory
    {
        $request->validate([
            'query' => ['nullable', 'string', 'max:200'],
            'status' => ['nullable', Rule::enum(CustomerStatusEnum::class)],
            'type_id' => ['nullable', 'uuid'],
            'billing_type' => ['nullable', Rule::enum(CustomerBillingTypeEnum::class)],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => self::PAGE_RULES,
        ]);

        $teamId = (string) $this->person($request)->current_team_id;
        $companies = FindCustomer::paginateForTeam(
            $teamId,
            search: Types::nullableString($request->get('query')),
            typeId: Types::nullableString($request->get('type_id')),
            billingType: CustomerBillingTypeEnum::tryFrom(Types::nullableString($request->get('billing_type')) ?? ''),
            status: CustomerStatusEnum::tryFrom(Types::nullableString($request->get('status')) ?? ''),
            perPage: self::PER_PAGE,
            sort: Types::nullableString($request->get('sort')) ?? 'name',
            direction: self::directionAskedFor($request, 'asc'),
            page: self::pageAskedFor($request),
        );
        $names = WorkspaceNames::forTeam($teamId, ChoiceListEnum::CustomerType);
        $balances = FindInvoice::balancesForCustomers($teamId, array_map(fn (Customer $company): string => $company->getId()->toString(), $companies->items()));

        return self::listing('companies', $companies, fn (Customer $company): array => [
            'id' => $company->getId()->toString(),
            'number' => $company->getNumber()->toInteger(),
            'name' => $company->getName()->toString(),
            'status' => $company->getStatus()->toString(),
            'type' => $names->named($company->getTypeId()->toNullableString()),
            'email' => $company->getEmail()->toNullableString(),
            'phone' => $company->getPhone()->toNullableString(),
            'contacts_count' => $company->getContactsCount()->toInteger(),
            'services_count' => $company->getServicesCount()->toInteger(),
            'currency' => $company->getCurrency()->toEnum()->value,
            'owes_in_cents' => $balances[$company->getId()->toString()]['balance_in_cents'] ?? 0,
            'overdue_in_cents' => $balances[$company->getId()->toString()]['overdue_in_cents'] ?? 0,
            'url' => route('customers.show', $company->getId()->toString()),
        ]);
    }
}
