<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Location\LocationEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Http\UploadedFile;

use function Pest\Laravel\actingAs;

function csvFile(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('customers.csv', $content);
}

it('imports customers and their contacts, matching common headings', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $csv = "\u{FEFF}Company Name,E-mail,Phone,Contact,Contact Email,Notes\n"
        ."Acme IT,hi@acme.test,08 9000 0000,Sam Lee,sam@acme.test,Pays on the 1st\n"
        ."Acme IT,,,Kim Wu,kim@acme.test,\n"
        ."Zeta Pty Ltd,ops@zeta.test,,,,\n";

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile($csv)])
        ->assertRedirectToRoute('customers.index')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Imported 2 companies. 2 contacts came with them.']);

    $acme = CustomerEloquentModel::query()->where('name', 'Acme IT')->sole();
    expect($acme)
        ->team_id->toBe($user->current_team_id)
        ->email->toBe('hi@acme.test')
        ->notes->toBe('Pays on the 1st')
        ->number->toBe(1);
    expect(ContactEloquentModel::query()->where('customer_id', $acme->id)->orderBy('first_name')->get(['first_name', 'last_name', 'email', 'is_primary'])->toArray())
        ->toBe([
            ['first_name' => 'Kim', 'last_name' => 'Wu', 'email' => 'kim@acme.test', 'is_primary' => false],
            ['first_name' => 'Sam', 'last_name' => 'Lee', 'email' => 'sam@acme.test', 'is_primary' => true],
        ]);
    expect(CustomerEloquentModel::query()->where('name', 'Zeta Pty Ltd')->sole()->email)->toBe('ops@zeta.test');
    expect(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::CustomersImported->value)->sole()->details)
        ->toEqual(['customers' => 2, 'contacts' => 2, 'matched' => 0, 'matched_contacts' => 0]);
});

it('imports a company\'s status, currency, terms and address, and a contact\'s phones, position and invoices', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $csv = "Company,Website,Status,Currency,Payment terms,Address,City,State,Postcode,Country,First name,Last name,Work phone,Mobile,Job title,Gets invoices\n"
        ."Acme IT,acme.test,Inactive,usd,Net 14,1 Hay St,Perth,WA,6000,Australia,Sam,Lee,08 9000 0001,0400 000 000,Office manager,yes\n";

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile($csv)])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('customers.index');

    $acme = CustomerEloquentModel::query()->sole();
    expect($acme)
        ->website->toBe('https://acme.test')
        ->status->toBe('inactive')
        ->currency->toBe('USD')
        ->days_to_pay->toBe(14);
    expect(LocationEloquentModel::query()->where('customer_id', $acme->id)->sole())
        ->name->toBe('Main office')
        ->street_one->toBe('1 Hay St')
        ->suburb->toBe('Perth')
        ->state->toBe('WA')
        ->postcode->toBe('6000')
        ->country->toBe('Australia')
        ->is_primary->toBeTrue();
    expect(ContactEloquentModel::query()->sole())
        ->work_phone->toBe('08 9000 0001')
        ->mobile_phone->toBe('0400 000 000')
        ->position->toBe('Office manager')
        ->receives_invoices->toBeTrue();
});

it('fills custom fields for companies and contacts, picking options by name', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $tier = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->select(['Gold', 'Silver'])->create(['team_id' => $user->current_team_id, 'name' => 'Tier']);
    $vip = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contact)->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $user->current_team_id, 'name' => 'VIP']);
    $csv = "Name,Tier,Contact name,Contact VIP\nAcme IT,gold,Sam Lee,yes\n";

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile($csv)])
        ->assertSessionHasNoErrors();

    $gold = collect($tier->options)->firstWhere('name', 'Gold')['id'];
    expect(CustomerEloquentModel::query()->sole()->custom_fields)->toBe([$tier->id => $gold])
        ->and(ContactEloquentModel::query()->sole()->custom_fields)->toBe([$vip->id => true]);
});

it('names a row whose custom field value is not one of its options', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->select(['Gold', 'Silver'])->create(['team_id' => $user->current_team_id, 'name' => 'Tier']);

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile("Name,Tier\nAcme IT,Bronze\n")])
        ->assertSessionHasErrors(['file' => 'Row 2: Tier has no option Bronze.']);

    expect(CustomerEloquentModel::query()->exists())->toBeFalse();
});

it('adds new contacts to a company the team already has, leaving the company as it is', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $acme = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Acme IT', 'email' => 'old@acme.test']);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $acme->id, 'first_name' => 'Sam', 'email' => 'sam@acme.test', 'is_primary' => true]);
    $csv = "Company,Email,Contact name,Contact email\n"
        ."ACME IT,new@acme.test,Sam Lee,SAM@acme.test\n"
        ."Acme IT,,Kim Wu,kim@acme.test\n";

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile($csv)])
        ->assertRedirectToRoute('customers.index')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Added 1 contact to a company you already had.']);

    expect(CustomerEloquentModel::query()->sole())
        ->id->toBe($acme->id)
        ->email->toBe('old@acme.test');
    expect(ContactEloquentModel::query()->where('customer_id', $acme->id)->orderBy('first_name')->get(['first_name', 'is_primary'])->toArray())
        ->toBe([
            ['first_name' => 'Kim', 'is_primary' => false],
            ['first_name' => 'Sam', 'is_primary' => true],
        ]);
});

it('asks which column holds what when a heading matches nothing, and saves nothing yet', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $tier = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Customer)->select()->create(['team_id' => $user->current_team_id, 'name' => 'Tier']);
    $csv = "Client,Email,Account manager\nAcme IT,hi@acme.test,Robin\n";

    actingAs($user)
        ->from(route('customers.import'))
        ->post(route('customers.import.store'), ['file' => csvFile($csv)])
        ->assertRedirect(route('customers.import'))
        ->assertInertiaFlash('customerColumns.file', 'customers.csv')
        ->assertInertiaFlash('customerColumns.headings', ['Client', 'Email', 'Account manager'])
        ->assertInertiaFlash('customerColumns.rows', [['Acme IT', 'hi@acme.test', 'Robin']])
        ->assertInertiaFlash('customerColumns.guess', ['name', 'email', '']);

    expect(CustomerEloquentModel::query()->exists())->toBeFalse()
        ->and(session('inertia.flash_data.customerColumns.fields'))->toContain(['key' => 'company_field:'.$tier->id, 'label' => 'Tier', 'group' => 'Company']);
});

it('asks when there is no column for the company name', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('customers.import.store'), ['file' => csvFile("Email,Phone\nhi@acme.test,1\n")])
        ->assertInertiaFlash('customerColumns.guess', ['email', 'phone']);

    expect(CustomerEloquentModel::query()->exists())->toBeFalse();
});

it('asks about a plain Email column beside contacts\' names, taking it for the contact\'s', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('customers.import.store'), ['file' => csvFile("Company,First name,Last name,Email\nAcme IT,Sam,Lee,sam@acme.test\n")])
        ->assertInertiaFlash('customerColumns.guess', ['name', 'contact_first_name', 'contact_last_name', 'contact_email']);

    expect(CustomerEloquentModel::query()->exists())->toBeFalse();
});

it('imports with the columns the person chose, leaving out those they skipped', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $csv = "Client,Email,Account manager\nAcme IT,hi@acme.test,Robin\n";

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile($csv), 'columns' => ['name', 'contact_email', '']])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('customers.index');

    expect(CustomerEloquentModel::query()->sole())
        ->name->toBe('Acme IT')
        ->email->toBeNull()
        ->notes->toBeNull();
});

it('refuses chosen columns without the company name, for another file, or with a field twice', function (array $columns, string $message): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('customers.import.store'), ['file' => csvFile("Client,Email\nAcme IT,hi@acme.test\n"), 'columns' => $columns])
        ->assertSessionHasErrors(['columns' => $message]);

    expect(CustomerEloquentModel::query()->exists())->toBeFalse();
})->with([
    'no company name' => [['', 'email'], 'Choose the column that holds the company name.'],
    'another file' => [['name'], 'Those columns are for a different file. Choose the file again.'],
    'a field twice' => [['name', 'name'], 'Each field can come from one column only.'],
    'an unknown field' => [['name', 'shoe_size'], 'Choose what each column holds from the list.'],
]);

it('imports tax IDs, naming them from their heading unless a label column says otherwise', function (string $headings, string $row, string $label, string $taxId): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile("{$headings}\n{$row}\n")])
        ->assertSessionHasNoErrors();

    expect(CustomerEloquentModel::query()->sole())
        ->tax_id->toBe($taxId)
        ->tax_id_label->toBe($label);
})->with([
    'an ABN column' => ['Name,ABN', 'Acme IT,12 345 678 901', 'ABN', '12 345 678 901'],
    'a VAT number column' => ['Name,VAT Number', 'Acme Ltd,GB123456789', 'VAT', 'GB123456789'],
    'a label column' => ['Name,Tax ID,Tax ID label', 'Acme Inc,12-3456789,EIN', 'EIN', '12-3456789'],
]);

it('imports nothing and names the rows when any row is invalid', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $csv = "Name,Email,Status,Currency\nAcme IT,hi@acme.test,,\n,missing@name.test,,\nZeta,not-an-email,,\nBeta,,Paused,\nGamma,,,XYZ\n";

    actingAs($user)
        ->post(route('customers.import.store'), ['file' => csvFile($csv)])
        ->assertSessionHasErrors(['file' => "Row 3 has no company name. Row 4: not-an-email isn't a valid email address. Row 5: the status should be Active or Inactive. Row 6: XYZ isn’t a currency we use. Use a code such as AUD."]);

    expect(CustomerEloquentModel::query()->exists())->toBeFalse();
});

it('refuses contacts from someone who may not add contacts', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['contact'], 'actions' => ['create']]);

    actingAs($member)
        ->post(route('customers.import.store'), ['file' => csvFile("Name,Contact name\nAcme IT,Sam Lee\n")])
        ->assertSessionHasErrors(['file' => "This file has contacts, and you aren't allowed to add contacts. Leave out the contact columns, or ask an admin."]);

    actingAs($member)
        ->post(route('customers.import.store'), ['file' => csvFile("Name\nAcme IT\n")])
        ->assertSessionHasNoErrors();

    expect(CustomerEloquentModel::query()->pluck('name')->all())->toBe(['Acme IT'])
        ->and(ContactEloquentModel::query()->exists())->toBeFalse();
});

it('needs the right to import companies', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['customer'], 'actions' => ['import']]);

    actingAs($member)
        ->post(route('customers.import.store'), ['file' => csvFile("Name\nAcme IT\n")])
        ->assertForbidden();

    expect(CustomerEloquentModel::query()->exists())->toBeFalse();
});

it('rejects a file with more rows than it takes at once', function (): void {
    $csv = "Name\n".implode("\n", array_map(fn (int $number): string => "Company {$number}", range(1, 1001)))."\n";

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('customers.import.store'), ['file' => csvFile($csv)])
        ->assertSessionHasErrors(['file' => 'You can import up to 1000 rows at a time. Split the file and import each part.']);

    expect(CustomerEloquentModel::query()->exists())->toBeFalse();
});

it('rejects a file with headings but no rows', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('customers.import.store'), ['file' => csvFile("Name\n")])
        ->assertSessionHasErrors(['file' => 'That file has a heading row but no companies under it.']);
});

it('requires a file', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('customers.import.store'), [])
        ->assertSessionHasErrors(['file' => 'Choose a CSV file to import.']);
});
