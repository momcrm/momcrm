<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Choice\ChoiceEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Invoice\InvoiceEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Payment\PaymentEloquentModel;
use App\Service\ServiceEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it("lists the current team's customers by name with their contact counts", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $zeta = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Zeta Pty Ltd']);
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme IT']);
    CustomerEloquentModel::factory()->create(['name' => 'Another team']);
    ContactEloquentModel::factory()->count(2)->create(['team_id' => $user->current_team_id, 'customer_id' => $zeta->id]);

    actingAs($user)
        ->get(route('customers.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('customers/index')
            ->where('customers.total', 2)
            ->where('customers.data.0.name', 'Acme IT')
            ->where('customers.data.1.name', 'Zeta Pty Ltd')
            ->where('customers.data.1.contacts_count', 2),
        );
});

it('searches customers by name or email', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme IT', 'email' => 'hi@acme.test']);
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Zeta', 'email' => 'ops@zeta.test']);

    actingAs($user)
        ->get(route('customers.index', ['search' => 'zeta.test']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('customers.total', 1)
            ->where('customers.data.0.name', 'Zeta')
            ->where('filters.search', 'zeta.test'),
        );
});

it('requires finishing onboarding', function (): void {
    actingAs(UserEloquentModel::factory()->notOnboarded()->withPersonalTeam()->create())
        ->get(route('customers.index'))
        ->assertRedirectToRoute('onboarding.about');
});

it('requires authentication', function (): void {
    get(route('customers.index'))->assertRedirectToRoute('login');
});

it('filters customers by type, billing type and status, and finds them by prefix', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $business = ChoiceEloquentModel::factory()->customerType()->create(['team_id' => $user->current_team_id]);
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme IT', 'prefix' => 'ACME', 'type_id' => $business->id, 'billing_type' => 'automatic']);
    CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Zeta', 'status' => 'inactive', 'billing_type' => 'excluded']);

    $names = fn (array $query): array => actingAs($user)->get(route('customers.index', $query))
        ->viewData('page')['props']['customers']['data'];

    expect(array_column($names(['type' => $business->id]), 'name'))->toBe(['Acme IT'])
        ->and(array_column($names(['billing' => 'excluded']), 'name'))->toBe(['Zeta'])
        ->and(array_column($names(['status' => 'inactive']), 'name'))->toBe(['Zeta'])
        ->and(array_column($names(['search' => 'acm']), 'name'))->toBe(['Acme IT']);
});

it('shows what each customer owes on sent invoices, their credit and how many services they have, not counting archived ones', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $invoice = fn (string $status) => InvoiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'status' => $status, 'tax_rate_basis_points' => 1000]);
    foreach (['sent', 'sent', 'draft', 'paid'] as $status) {
        InvoiceItemEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'invoice_id' => $invoice($status)->id, 'quantity' => 2, 'unit_price_in_cents' => 5000]);
    }
    ServiceEloquentModel::factory()->count(3)->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);
    ServiceEloquentModel::factory()->archived()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id]);
    PaymentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'amount_in_cents' => 1500]);

    actingAs($user)
        ->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('customers.data.0.balance_in_cents', 22000)
            ->where('customers.data.0.credit_in_cents', 1500)
            ->where('customers.data.0.services_count', 3),
        );
});

it('filters customers by a custom field, ignoring a filter on a ticket field', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['onboarded_at' => now()]);
    $teamId = $user->current_team_id;
    $vip = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $teamId]);
    $ticketField = CustomFieldEloquentModel::factory()->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $teamId]);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Important', 'custom_fields' => [$vip->id => true]]);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Ordinary']);

    actingAs($user)
        ->get(route('customers.index', ['cf' => [$vip->id => '1', $ticketField->id => '1']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.custom_fields', [$vip->id => '1'])
            ->where('customers.total', 1)
            ->where('customers.data.0.name', 'Important')
            ->where('customers.data.0.custom_field_labels', []),
        );
});

it('sorts customers by a column or a custom field in either direction, and by name when the sort is unknown', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $seats = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Acme IT', 'number' => 2, 'custom_fields' => [$seats->id => 40]]);
    CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Zeta', 'number' => 1, 'custom_fields' => [$seats->id => 5]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $acme->id]);

    $names = fn (array $query): array => array_column(
        actingAs($user)->get(route('customers.index', $query))->viewData('page')['props']['customers']['data'],
        'name',
    );

    expect($names(['sort' => 'name', 'direction' => 'desc']))->toBe(['Zeta', 'Acme IT'])
        ->and($names(['sort' => 'number']))->toBe(['Zeta', 'Acme IT'])
        ->and($names(['sort' => 'contacts_count', 'direction' => 'desc']))->toBe(['Acme IT', 'Zeta'])
        ->and($names(['sort' => "cf:{$seats->id}"]))->toBe(['Zeta', 'Acme IT'])
        ->and($names(['sort' => "cf:{$seats->id}", 'direction' => 'desc']))->toBe(['Acme IT', 'Zeta'])
        ->and($names(['sort' => 'team_id', 'direction' => 'sideways']))->toBe(['Acme IT', 'Zeta']);

    actingAs($user)
        ->get(route('customers.index', ['sort' => 'team_id', 'direction' => 'sideways']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'name')
            ->where('filters.direction', 'asc'),
        );
});

it('says for each customer whether the viewer may change it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page->where('customers.data.0.can.update', true));

    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['customer'], 'actions' => ['update']]);

    actingAs($member)->get(route('customers.index'))
        ->assertInertia(fn (Assert $page) => $page->where('customers.data.0.can.update', false));
});

it('says whether the person may import companies', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['customer'], 'actions' => ['import']]);

    actingAs($owner)->get(route('customers.index'))->assertInertia(fn (Assert $page) => $page->where('can.import', true));
    actingAs($member)->get(route('customers.index'))->assertInertia(fn (Assert $page) => $page->where('can.import', false));
});
