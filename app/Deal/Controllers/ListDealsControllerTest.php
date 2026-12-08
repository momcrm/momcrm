<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Deal\DealEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it("lists the current team's deals, newest first", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Northwind']);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'first_name' => 'Ada', 'last_name' => 'Byrne']);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Old', 'created_at' => now()->subDay()]);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Website', 'customer_id' => $customer->id, 'contact_id' => $contact->id, 'amount_in_cents' => 200_000, 'probability' => 25]);
    DealEloquentModel::factory()->create(['name' => 'Another team']);

    actingAs($user)
        ->get(route('deals.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('deals/index')
            ->where('deals.total', 2)
            ->where('deals.data.0.name', 'Website')
            ->where('deals.data.0.customer_name', 'Northwind')
            ->where('deals.data.0.contact_name', 'Ada Byrne')
            ->where('deals.data.0.weighted_amount_in_cents', 50_000)
            ->where('deals.data.1.name', 'Old')
            ->where('deals.data.1.customer_name', null)
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'desc'),
        );
});

it("searches deals by name, their company's name, or their contact's name or email", function (string $search, string $found): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $northwind = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Northwind']);
    $kim = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Kim', 'last_name' => 'Lowe', 'email' => 'kim@two.test']);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Website', 'customer_id' => $northwind->id]);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Support plan', 'contact_id' => $kim->id]);

    actingAs($user)
        ->get(route('deals.index', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page->where('deals.total', 1)->where('deals.data.0.name', $found));
})->with([
    'name' => ['support', 'Support plan'],
    'company' => ['northwind', 'Website'],
    'contact name' => ['lowe', 'Support plan'],
    'contact email' => ['two.test', 'Support plan'],
]);

it('filters deals by status, source, company, owner and a custom field', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $contacted = FindChoice::byNameForTeam($teamId, ChoiceListEnum::DealStatus, 'Demo')->getId()->toString();
    $referral = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadSource, 'Referral')->getId()->toString();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $hot = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $teamId]);
    $match = ['team_id' => $teamId, 'status_id' => $contacted, 'source_id' => $referral, 'customer_id' => $customer->id, 'owner_id' => $user->id, 'custom_fields' => [$hot->id => true]];
    DealEloquentModel::factory()->create([...$match, 'name' => 'Match']);
    DealEloquentModel::factory()->create([...$match, 'name' => 'New', 'status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::DealStatus, 'Qualification')->getId()->toString()]);
    DealEloquentModel::factory()->create([...$match, 'name' => 'No source', 'source_id' => null]);
    DealEloquentModel::factory()->create([...$match, 'name' => 'No company', 'customer_id' => null]);
    DealEloquentModel::factory()->create([...$match, 'name' => 'Nobody', 'owner_id' => null]);
    DealEloquentModel::factory()->create([...$match, 'name' => 'Unticked', 'custom_fields' => []]);

    actingAs($user)
        ->get(route('deals.index', ['status' => $contacted, 'source' => $referral, 'customer' => $customer->id, 'owner' => $user->id, 'cf' => [$hot->id => '1']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', $contacted)
            ->where('filters.source', $referral)
            ->where('filters.customer', $customer->id)
            ->where('filters.owner', $user->id)
            ->where('filters.custom_fields', [$hot->id => '1'])
            ->where('deals.total', 1)
            ->where('deals.data.0.name', 'Match'),
        );

    actingAs($user)
        ->get(route('deals.index', ['owner' => 'none', 'status' => 'not-a-uuid']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.owner', 'none')
            ->where('filters.status', null)
            ->where('deals.total', 1)
            ->where('deals.data.0.name', 'Nobody'),
        );
});

it("sorts deals by a column, a status's place in the list, their company's name or a custom field, and newest first when the sort is unknown", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $score = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    $zeta = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Zeta']);
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Acme']);
    DealEloquentModel::factory()->inStatus('Proposal')->create(['team_id' => $teamId, 'name' => 'Ann', 'customer_id' => $zeta->id, 'amount_in_cents' => 100, 'probability' => 50, 'custom_fields' => [$score->id => 40], 'created_at' => now()->subDay()]);
    DealEloquentModel::factory()->inStatus('Demo')->create(['team_id' => $teamId, 'name' => 'Bob', 'customer_id' => $acme->id, 'amount_in_cents' => 900, 'probability' => 25, 'custom_fields' => [$score->id => 5]]);

    $names = fn (array $query): array => array_column(
        actingAs($user)->get(route('deals.index', $query))->viewData('page')['props']['deals']['data'],
        'name',
    );

    expect($names(['sort' => 'name', 'direction' => 'asc']))->toBe(['Ann', 'Bob'])
        ->and($names(['sort' => 'name']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'amount']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'probability']))->toBe(['Ann', 'Bob'])
        ->and($names(['sort' => 'customer', 'direction' => 'asc']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'status', 'direction' => 'asc']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => "cf:{$score->id}", 'direction' => 'asc']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'team_id', 'direction' => 'asc']))->toBe(['Ann', 'Bob']);

    actingAs($user)
        ->get(route('deals.index', ['sort' => 'team_id', 'direction' => 'sideways']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'desc'),
        );
});

it('lists deals in board order for the board, keeping the filters and the table sort', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Second', 'position' => 1]);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'First', 'position' => 0, 'created_at' => now()->subDay()]);
    DealEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Owned', 'owner_id' => $user->id, 'position' => 2]);

    actingAs($user)
        ->get(route('deals.index', ['view' => 'board', 'owner' => 'none', 'sort' => 'amount', 'direction' => 'asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.view', 'board')
            ->where('filters.sort', 'amount')
            ->where('filters.direction', 'asc')
            ->where('deals.total', 2)
            ->where('deals.data.0.name', 'First')
            ->where('deals.data.1.name', 'Second'),
        );

    actingAs($user)
        ->get(route('deals.index', ['view' => 'gallery']))
        ->assertInertia(fn (Assert $page) => $page->where('filters.view', 'table'));
});

it('counts each deal\'s open tasks', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $busy = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'created_at' => now()->subDay()]);
    $idle = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    TaskEloquentModel::factory()->forDeal($busy)->count(2)->create();
    TaskEloquentModel::factory()->forDeal($busy)->done()->create();

    actingAs($user)
        ->get(route('deals.index', ['view' => 'board']))
        ->assertInertia(fn (Assert $page) => $page->where('deals.data', fn ($rows): bool => collect($rows)->pluck('open_tasks_count', 'id')->sortKeys()->all() === collect([$busy->id => 2, $idle->id => 0])->sortKeys()->all()));
});

it('says for each deal whether the viewer may change it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->get(route('deals.index'))
        ->assertInertia(fn (Assert $page) => $page->where('deals.data.0.can.update', true));

    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['update']]);

    actingAs($member)->get(route('deals.index'))
        ->assertInertia(fn (Assert $page) => $page->where('deals.data.0.can.update', false));
});

it('requires authentication', function (): void {
    get(route('deals.index'))->assertRedirect(route('login'));
});
