<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;

function leadChoiceId(string $teamId, ChoiceListEnum $list, string $name): string
{
    return (string) FindChoice::byNameForTeam($teamId, $list, $name)->getId()->toNullableString();
}

it('converts a lead into a deal with a new company and contact made from it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $owner = UserEloquentModel::factory()->inTeam($teamId)->create();
    $lead = LeadEloquentModel::factory()->create([
        'team_id' => $teamId,
        'first_name' => 'Ada',
        'last_name' => 'Byrne',
        'email' => 'ada@northwind.test',
        'phone' => '08 9000 0000',
        'mobile_phone' => '0400 000 000',
        'job_title' => 'Practice manager',
        'organization' => 'Northwind',
        'website' => 'https://northwind.test',
        'owner_id' => $owner->id,
        'source_id' => leadChoiceId($teamId, ChoiceListEnum::LeadSource, 'Referral'),
    ]);

    $response = actingAs($user)->post(route('leads.convert', $lead->id), [
        'company' => 'new',
        'customer_name' => 'Northwind Pty Ltd',
        'contact' => 'new',
        'status_id' => leadChoiceId($teamId, ChoiceListEnum::DealStatus, 'Proposal'),
        'amount_in_cents' => 480_000,
        'expected_close_on' => '2027-01-31',
    ]);

    $deal = DealEloquentModel::query()->sole();
    $customer = CustomerEloquentModel::query()->sole();
    $contact = ContactEloquentModel::query()->sole();
    $response->assertRedirect(route('deals.show', $deal->id));

    expect($customer->only(['team_id', 'name', 'website', 'status', 'is_sample']))->toEqual(['team_id' => $teamId, 'name' => 'Northwind Pty Ltd', 'website' => 'https://northwind.test', 'status' => 'active', 'is_sample' => false])
        ->and($contact->only(['customer_id', 'first_name', 'last_name', 'email', 'work_phone', 'mobile_phone', 'position', 'is_primary']))->toEqual([
            'customer_id' => $customer->id,
            'first_name' => 'Ada',
            'last_name' => 'Byrne',
            'email' => 'ada@northwind.test',
            'work_phone' => '08 9000 0000',
            'mobile_phone' => '0400 000 000',
            'position' => 'Practice manager',
            'is_primary' => true,
        ])
        ->and($deal->only(['team_id', 'name', 'customer_id', 'contact_id', 'lead_id', 'owner_id', 'source_id', 'status_id', 'amount_in_cents', 'probability', 'expected_close_on']))->toEqual([
            'team_id' => $teamId,
            'name' => 'Northwind Pty Ltd',
            'customer_id' => $customer->id,
            'contact_id' => $contact->id,
            'lead_id' => $lead->id,
            'owner_id' => $owner->id,
            'source_id' => leadChoiceId($teamId, ChoiceListEnum::LeadSource, 'Referral'),
            'status_id' => leadChoiceId($teamId, ChoiceListEnum::DealStatus, 'Proposal'),
            'amount_in_cents' => 480_000,
            'probability' => 50,
            'expected_close_on' => '2027-01-31',
        ])
        ->and($lead->fresh()->converted_at)->not->toBeNull()
        ->and($lead->fresh()->status_id)->toBe(leadChoiceId($teamId, ChoiceListEnum::LeadStatus, 'Qualified'))
        ->and(ActivityEloquentModel::query()->where('subject_id', $lead->id)->where('type', 'lead_converted')->value('details'))->toEqual(['name' => 'Ada Byrne', 'deal' => 'Northwind Pty Ltd']);
});

it("links the deal to the team's company and contact when they are picked", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental', 'currency' => 'NZD']);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customer->id]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($user)->post(route('leads.convert', $lead->id), [
        'company' => 'existing',
        'customer_id' => $customer->id,
        'contact' => 'existing',
        'contact_id' => $contact->id,
        'name' => 'Harbour Dental — new website',
    ])->assertSessionHasNoErrors();

    expect(CustomerEloquentModel::query()->count())->toBe(1)
        ->and(ContactEloquentModel::query()->count())->toBe(1)
        ->and(DealEloquentModel::query()->sole()->only(['name', 'customer_id', 'contact_id', 'currency', 'status_id']))->toEqual([
            'name' => 'Harbour Dental — new website',
            'customer_id' => $customer->id,
            'contact_id' => $contact->id,
            'currency' => 'NZD',
            'status_id' => leadChoiceId($teamId, ChoiceListEnum::DealStatus, 'Qualification'),
        ]);
});

it('names a deal with no company after the lead', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Sam', 'last_name' => 'Lowe']);

    actingAs($user)->post(route('leads.convert', $lead->id), ['company' => 'none', 'contact' => 'none'])->assertSessionHasNoErrors();

    expect(DealEloquentModel::query()->sole()->only(['name', 'customer_id', 'contact_id']))->toEqual(['name' => 'Sam Lowe', 'customer_id' => null, 'contact_id' => null]);
});

it('gives back the deal a lead already became instead of converting it again', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $convert = fn () => actingAs($user)->post(route('leads.convert', $lead->id), ['company' => 'new', 'customer_name' => 'Northwind', 'contact' => 'none']);

    $convert();
    $deal = DealEloquentModel::query()->sole();

    $convert()->assertRedirect(route('deals.show', $deal->id));

    expect(DealEloquentModel::query()->count())->toBe(1)
        ->and(CustomerEloquentModel::query()->count())->toBe(1);
});

it('carries custom fields over to the deal fields of the same name and type', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $leadBudget = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId, 'name' => 'Budget']);
    $dealBudget = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId, 'name' => 'budget']);
    $leadTemperature = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->select(['Hot', 'Cold'])->create(['team_id' => $teamId, 'name' => 'Temperature']);
    $dealTemperature = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->select(['Cold', 'Hot'])->create(['team_id' => $teamId, 'name' => 'Temperature']);
    $leadNotes = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->create(['team_id' => $teamId, 'name' => 'Notes']);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId, 'name' => 'Notes']);
    $leadPartner = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->linkingTo(CustomFieldRelationEnum::Customer)->create(['team_id' => $teamId, 'name' => 'Partner']);
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Deal)->linkingTo(CustomFieldRelationEnum::Customer)->create(['team_id' => $teamId, 'name' => 'Partner']);
    $partner = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [
        $leadBudget->id => 5000,
        $leadTemperature->id => $leadTemperature->options[0]['id'],
        $leadNotes->id => 'Met at the expo',
        $leadPartner->id => $partner->id,
    ]]);

    actingAs($user)->post(route('leads.convert', $lead->id), ['company' => 'none', 'contact' => 'none'])->assertSessionHasNoErrors();

    expect(DealEloquentModel::query()->sole()->custom_fields)->toEqual([
        $dealBudget->id => 5000,
        $dealTemperature->id => $dealTemperature->options[1]['id'],
    ]);
});

it('refuses to convert a lost lead', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->inStatus('Junk')->create(['team_id' => $user->current_team_id]);

    actingAs($user)->post(route('leads.convert', $lead->id), ['company' => 'none', 'contact' => 'none'])
        ->assertSessionHasErrors(['lead' => 'A lost lead cannot be converted. Move it to another status first.']);

    expect(DealEloquentModel::query()->count())->toBe(0)
        ->and($lead->fresh()->converted_at)->toBeNull();
});

it('checks what the conversion is asked to make or pick', function (array $sent, array $lead, string $field, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $found = LeadEloquentModel::factory()->create(['team_id' => $teamId, ...$lead]);
    $sent = array_map(fn (mixed $value): mixed => match ($value) {
        'another team' => CustomerEloquentModel::factory()->create()->id,
        'lost status' => leadChoiceId($teamId, ChoiceListEnum::DealStatus, 'Lost'),
        default => $value,
    }, $sent);

    actingAs($user)->post(route('leads.convert', $found->id), $sent)->assertSessionHasErrors([$field => $message]);

    expect(DealEloquentModel::query()->count())->toBe(0)
        ->and(CustomerEloquentModel::query()->where('team_id', $teamId)->count())->toBe(0);
})->with([
    'no company choice' => [['contact' => 'none'], [], 'company', 'The company field is required.'],
    'existing company not chosen' => [['company' => 'existing', 'contact' => 'none'], [], 'customer_id', 'Choose the company.'],
    "another team's company" => [['company' => 'existing', 'customer_id' => 'another team', 'contact' => 'none'], [], 'customer_id', "Choose one of your team's companies."],
    'new company with no name' => [['company' => 'new', 'customer_name' => ' ', 'contact' => 'none'], [], 'customer_name', 'Give the new company a name.'],
    'new contact with no company' => [['company' => 'none', 'contact' => 'new'], [], 'contact', 'A new contact needs a company. Make or choose one, or choose no contact.'],
    'new contact from no name' => [['company' => 'new', 'customer_name' => 'Northwind', 'contact' => 'new'], ['first_name' => null, 'last_name' => null], 'contact', 'The lead has no first name to make a contact from. Choose a contact, or none.'],
    'a lost deal status' => [['company' => 'none', 'contact' => 'none', 'status_id' => 'lost status'], [], 'status_id', 'A new deal cannot start lost.'],
]);

it('needs the right to add a deal, and to add a company or contact it makes', function (string $resource, array $sent): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => [$resource], 'actions' => ['create']]);

    actingAs($member)->post(route('leads.convert', $lead->id), $sent)->assertForbidden();

    expect(DealEloquentModel::query()->count())->toBe(0);
})->with([
    'deal' => ['deal', ['company' => 'none', 'contact' => 'none']],
    'company' => ['customer', ['company' => 'new', 'customer_name' => 'Northwind', 'contact' => 'none']],
    'contact' => ['contact', ['company' => 'new', 'customer_name' => 'Northwind', 'contact' => 'new']],
]);

it("returns not found for another team's lead", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create();

    actingAs($user)->post(route('leads.convert', $lead->id), ['company' => 'none', 'contact' => 'none'])->assertNotFound();

    expect(DealEloquentModel::query()->count())->toBe(0);
});
