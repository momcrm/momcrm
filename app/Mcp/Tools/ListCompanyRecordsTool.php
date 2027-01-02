<?php

declare(strict_types=1);

namespace App\Mcp\Tools;

use App\Asset\Actions\FindAsset;
use App\Asset\Asset;
use App\Contract\Actions\FindContract;
use App\Contract\Contract;
use App\Customer\Actions\FindCustomer;
use App\Location\Actions\FindLocation;
use App\Location\Location;
use App\Service\Actions\FindService;
use App\Shared\Types;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Illuminate\Validation\Rule;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsOpenWorld;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_company_records')]
#[Description('List a company\'s locations, assets, services or contracts, 25 at a time, by name. Leaves out archived services.')]
#[IsReadOnly]
#[IsOpenWorld(false)]
final class ListCompanyRecordsTool extends AbstractTool
{
    private const string ASSETS = 'assets';

    private const string CONTRACTS = 'contracts';

    private const string LOCATIONS = 'locations';

    private const string SERVICES = 'services';

    /**
     * @var list<string>
     */
    private const array KINDS = [self::LOCATIONS, self::ASSETS, self::SERVICES, self::CONTRACTS];

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'company_id' => $schema->string()->required(),
            'kind' => $schema->string()->enum(self::KINDS)->required(),
            'page' => $schema->integer()->min(1),
        ];
    }

    public function handle(Request $request): Response|ResponseFactory
    {
        $request->validate([
            'company_id' => ['required', 'uuid'],
            'kind' => ['required', Rule::in(self::KINDS)],
            'page' => self::PAGE_RULES,
        ]);

        $teamId = (string) $this->person($request)->current_team_id;
        $companyId = Types::string($request->get('company_id'));
        $kind = Types::string($request->get('kind'));
        $page = self::pageAskedFor($request);

        if (FindCustomer::byIdForTeam($companyId, $teamId)->isNull()) {
            return Response::error(__('There is no such company in this team.'));
        }

        [$total, $records] = match ($kind) {
            self::ASSETS => self::assets($companyId, $teamId, $page),
            self::CONTRACTS => self::contracts($companyId, $teamId, $page),
            self::SERVICES => self::services($companyId, $teamId, $page),
            default => self::locations($companyId, $teamId, $page),
        };

        return Response::structured([
            $kind => $records,
            'total' => $total,
            'page' => $page,
            'last_page' => max(1, (int) ceil($total / self::PER_PAGE)),
        ]);
    }

    /**
     * @return array{int, list<array<string, mixed>>}
     */
    private static function locations(string $companyId, string $teamId, int $page): array
    {
        $locations = FindLocation::forCustomer($companyId, $teamId);

        return [$locations->count(), array_values($locations->forPage($page, self::PER_PAGE)->map(fn (Location $location): array => [
            ...self::only($location->toSummary(), ['id', 'name', 'street_one', 'street_two', 'suburb', 'state', 'postcode', 'country', 'is_primary']),
            'url' => route('customers.locations', [$companyId, 'location' => $location->getId()->toString()]),
        ])->all())];
    }

    /**
     * @return array{int, list<array<string, mixed>>}
     */
    private static function assets(string $companyId, string $teamId, int $page): array
    {
        $assets = FindAsset::forCustomer($companyId, $teamId);

        return [$assets->count(), array_values($assets->forPage($page, self::PER_PAGE)->map(fn (Asset $asset): array => [
            ...self::only($asset->toSummary(), ['id', 'name', 'serial_number', 'status', 'description', 'location_id']),
            'labels' => array_column($asset->getLabels()->toDataCollection()->toTags(), 'name'),
            'url' => route('customers.assets', [$companyId, 'asset' => $asset->getId()->toString()]),
        ])->all())];
    }

    /**
     * @return array{int, list<array<string, mixed>>}
     */
    private static function services(string $companyId, string $teamId, int $page): array
    {
        $services = FindService::forCustomer($companyId, $teamId)->withoutArchived();

        return [$services->count(), array_map(fn (array $service): array => [
            ...self::only($service, ['id', 'name', 'status', 'quantity', 'currency', 'auto_renew', 'billing_starts_on', 'ends_on', 'note', 'contact_id']),
            'location' => self::linked(Types::nullableString($service['location_id']), Types::nullableString($service['location_name'])),
            'billing_period_in_months' => $service['effective_billing_period_in_months'],
            'price_per_period_in_cents' => $service['rental_in_cents'],
            'url' => route('customers.services', $companyId),
        ], $services->forPage($page, self::PER_PAGE)->values()->toListItems())];
    }

    /**
     * @return array{int, list<array<string, mixed>>}
     */
    private static function contracts(string $companyId, string $teamId, int $page): array
    {
        $contracts = FindContract::forCustomer($companyId, $teamId);

        return [$contracts->count(), array_values($contracts->forPage($page, self::PER_PAGE)->map(fn (Contract $contract): array => [
            ...self::only($contract->toSummary(), ['id', 'title', 'type', 'status', 'signed_on', 'starts_on', 'ends_on', 'purchase_order', 'description', 'notes']),
            'url' => route('customers.contracts', [$companyId, 'contract' => $contract->getId()->toString()]),
        ])->all())];
    }
}
