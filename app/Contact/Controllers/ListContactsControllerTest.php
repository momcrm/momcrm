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
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailScore\EmailScoreEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;

it("lists the current team's contacts with their customer", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme IT']);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'first_name' => 'Sam', 'last_name' => 'Lee']);
    ContactEloquentModel::factory()->create(['first_name' => 'Another team']);

    actingAs($user)
        ->get(route('contacts.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('contacts/index')
            ->where('contacts.total', 1)
            ->where('contacts.data.0.full_name', 'Sam Lee')
            ->where('contacts.data.0.customer_name', 'Acme IT'),
        );
});

it("searches contacts by name, email or their company's name", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Sam', 'email' => 'sam@acme.test']);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Kim', 'email' => 'kim@acme.test']);

    actingAs($user)
        ->get(route('contacts.index', ['search' => 'kim']))
        ->assertInertia(fn (Assert $page) => $page->where('contacts.total', 1)->where('contacts.data.0.first_name', 'Kim'));

    $acme = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme Plumbing']);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $acme->id, 'first_name' => 'Jo', 'email' => null]);

    actingAs($user)
        ->get(route('contacts.index', ['search' => 'plumbing']))
        ->assertInertia(fn (Assert $page) => $page->where('contacts.total', 1)->where('contacts.data.0.first_name', 'Jo'));
});

it('filters contacts by portal role, primary contact, portal access and a custom field', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $billing = FindChoice::byNameForTeam((string) $teamId, ChoiceListEnum::ContactRole, 'Billing')->getId()->toString();
    $decides = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $teamId]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Match', 'contact_role_id' => $billing, 'is_primary' => true, 'portal_access' => true, 'custom_fields' => [$decides->id => true]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'No role', 'is_primary' => true, 'portal_access' => true, 'custom_fields' => [$decides->id => true]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Not primary', 'contact_role_id' => $billing, 'portal_access' => true, 'custom_fields' => [$decides->id => true]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'No portal', 'contact_role_id' => $billing, 'is_primary' => true, 'custom_fields' => [$decides->id => true]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Unticked', 'contact_role_id' => $billing, 'is_primary' => true, 'portal_access' => true]);

    actingAs($user)
        ->get(route('contacts.index', ['role' => $billing, 'primary' => '1', 'portal' => '1', 'cf' => [$decides->id => '1']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.role', $billing)
            ->where('filters.primary', '1')
            ->where('filters.portal', '1')
            ->where('filters.custom_fields', [$decides->id => '1'])
            ->where('contacts.total', 1)
            ->where('contacts.data.0.first_name', 'Match'),
        );

    actingAs($user)
        ->get(route('contacts.index', ['primary' => '0', 'portal' => 'maybe']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.portal', null)
            ->where('contacts.total', 1)
            ->where('contacts.data.0.first_name', 'Not primary'),
        );
});

it("sorts contacts by a column, their company's name or a custom field in either direction, and by name when the sort is unknown", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $age = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    $zeta = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Zeta']);
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Acme']);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $zeta->id, 'first_name' => 'Ann', 'email' => 'z@zeta.test', 'custom_fields' => [$age->id => 40]]);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $acme->id, 'first_name' => 'Bob', 'email' => 'a@acme.test', 'custom_fields' => [$age->id => 5]]);

    $names = fn (array $query): array => array_column(
        actingAs($user)->get(route('contacts.index', $query))->viewData('page')['props']['contacts']['data'],
        'first_name',
    );

    expect($names(['sort' => 'name', 'direction' => 'desc']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'email']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'customer']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'customer', 'direction' => 'desc']))->toBe(['Ann', 'Bob'])
        ->and($names(['sort' => "cf:{$age->id}"]))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'team_id', 'direction' => 'sideways']))->toBe(['Ann', 'Bob']);

    actingAs($user)
        ->get(route('contacts.index', ['sort' => 'team_id', 'direction' => 'sideways']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'name')
            ->where('filters.direction', 'asc'),
        );
});

it('says for each contact whether the viewer may change it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    ContactEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->get(route('contacts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('contacts.data.0.can.update', true));

    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['contact'], 'actions' => ['update']]);

    actingAs($member)->get(route('contacts.index'))
        ->assertInertia(fn (Assert $page) => $page->where('contacts.data.0.can.update', false));
});

it('opens a contact in its sheet with their company and what may be done with them', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme IT']);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'first_name' => 'Sam']);

    actingAs($user)
        ->get(route('contacts.index', ['contact' => $contact->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('contacts/index')
            ->where('opened.contact.first_name', 'Sam')
            ->where('opened.customer', ['id' => $customer->id, 'name' => 'Acme IT'])
            ->where('opened.can.update', true),
        );
});

it("lists the contact's deals in its sheet, newest first", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme IT']);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'first_name' => 'Sam']);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'contact_id' => $contact->id, 'name' => 'Website', 'created_at' => now()->subDay()]);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'contact_id' => $contact->id, 'customer_id' => $customer->id, 'name' => 'Support plan']);
    DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Someone else']);
    DealEloquentModel::factory()->create(['contact_id' => $contact->id, 'name' => 'Another team']);

    actingAs($user)
        ->get(route('contacts.index', ['contact' => $contact->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->has('opened.deals', 2)
            ->where('opened.deals.0.name', 'Support plan')
            ->where('opened.deals.0.customer_name', 'Acme IT')
            ->where('opened.deals.1.name', 'Website'),
        );
});

it("returns not found when opening another team's contact", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('contacts.index', ['contact' => ContactEloquentModel::factory()->create()->id]))
        ->assertNotFound();
});

it('says what each contact said about marketing emails, and filters by it', function (?string $filter, array $found): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $customerId = CustomerEloquentModel::factory()->create(['team_id' => $teamId])->id;
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'first_name' => 'A subscribed', 'email' => 'Sub@Example.com']);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'first_name' => 'B unsubscribed', 'email' => 'out@example.com']);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'first_name' => 'C unasked', 'email' => 'new@example.com']);
    EmailPreferenceEloquentModel::factory()->subscribed()->create(['team_id' => $teamId, 'email' => 'sub@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $teamId, 'email' => 'out@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['email' => 'new@example.com']);

    actingAs($user)
        ->get(route('contacts.index', ['marketing' => $filter]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.marketing', $filter)
            ->where('contacts.data', fn ($contacts): bool => collect($contacts)->pluck('marketing_status', 'first_name')->all() === $found),
        );
})->with([
    'no filter' => [null, ['A subscribed' => 'subscribed', 'B unsubscribed' => 'unsubscribed', 'C unasked' => null]],
    'subscribed' => ['subscribed', ['A subscribed' => 'subscribed']],
    'unsubscribed' => ['unsubscribed', ['B unsubscribed' => 'unsubscribed']],
    'nothing said' => ['none', ['C unasked' => null]],
]);

it('says what the contact open in its sheet said about marketing emails', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $contact = ContactEloquentModel::factory()->create([
        'team_id' => $user->current_team_id,
        'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id])->id,
        'email' => 'Out@example.com',
    ]);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $user->current_team_id, 'email' => 'out@example.com']);

    actingAs($user)
        ->get(route('contacts.index', ['contact' => $contact->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('opened.emailPreference.status', 'unsubscribed')
            ->where('opened.emailPreference.source', 'person')
            ->where('opened.emailPreference.locked', true),
        );
});

it("shows each contact's email score, and filters by it", function (?string $filter, array $found): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $customerId = CustomerEloquentModel::factory()->create(['team_id' => $teamId])->id;
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'first_name' => 'A hot', 'email' => 'Hot@Example.com']);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'first_name' => 'B warm', 'email' => 'warm@example.com']);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'first_name' => 'C cold', 'email' => 'cold@example.com']);
    EmailScoreEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'hot@example.com', 'score' => 12]);
    EmailScoreEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'warm@example.com', 'score' => 5]);
    EmailScoreEloquentModel::factory()->create(['email' => 'cold@example.com', 'score' => 40]);

    actingAs($user)
        ->get(route('contacts.index', ['score' => $filter]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.score', $filter)
            ->where('contacts.data', fn ($contacts): bool => collect($contacts)->pluck('email_score', 'first_name')->all() === $found),
        );
})->with([
    'no filter' => [null, ['A hot' => 12, 'B warm' => 5, 'C cold' => 0]],
    'at least ten' => ['10', ['A hot' => 12]],
    'no score' => ['none', ['C cold' => 0]],
]);

it('shows the email score of the contact open in its sheet', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $contact = ContactEloquentModel::factory()->create([
        'team_id' => $user->current_team_id,
        'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id])->id,
        'email' => 'Hot@example.com',
    ]);
    EmailScoreEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'hot@example.com', 'score' => 9]);

    actingAs($user)
        ->get(route('contacts.index', ['contact' => $contact->id]))
        ->assertInertia(fn (Assert $page) => $page->where('opened.emailScore', 9));
});
