<?php

declare(strict_types=1);

use App\Attachment\AttachmentEloquentModel;
use App\Contract\ContractEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\User\UserEloquentModel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

it('adds a contract to a customer and opens it on the contracts tab', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    $response = actingAs($user)
        ->post(route('contracts.store', $customer->id), [
            'title' => 'Managed services',
            'type' => 'msa',
            'status' => 'active',
            'signed_on' => '2026-01-10',
            'starts_on' => '2026-02-01',
            'ends_on' => '2027-01-31',
            'purchase_order' => 'PO-1234',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    expect(ContractEloquentModel::query()->sole())
        ->team_id->toBe($user->current_team_id)
        ->customer_id->toBe($customer->id)
        ->type->toBe('msa')
        ->status->toBe('active')
        ->ends_on->toBe('2027-01-31')
        ->purchase_order->toBe('PO-1234');

    $response->assertRedirect(route('customers.contracts', ['customer' => $customer->id, 'contract' => ContractEloquentModel::query()->sole()->id]))
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'Managed services added.']);
});

it('goes back to the contracts tab with its filters kept, opening the new contract', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    $response = actingAs($user)
        ->from(route('customers.contracts', ['customer' => $customer->id, 'status' => 'active', 'sort' => 'ends_on']))
        ->post(route('contracts.store', $customer->id), [
            'title' => 'Draft NDA',
            'type' => 'nda',
            'status' => 'draft',
        ]);

    $response->assertRedirect(route('customers.contracts', [
        'customer' => $customer->id,
        'status' => 'active',
        'sort' => 'ends_on',
        'contract' => ContractEloquentModel::query()->sole()->id,
    ]));
});

it('needs a title, type and status, and an end on or after the start', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->post(route('contracts.store', $customer->id), ['type' => 'lease', 'starts_on' => '2026-02-01', 'ends_on' => '2026-01-01'])
        ->assertSessionHasErrors(['title', 'type', 'status', 'ends_on' => "The end date can't be before the start date."]);

    expect(ContractEloquentModel::query()->exists())->toBeFalse();
});

it("returns not found for another team's customer", function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('contracts.store', CustomerEloquentModel::factory()->create()->id), ['title' => 'NDA', 'type' => 'nda', 'status' => 'draft'])
        ->assertNotFound();
});

it('adds a contract with its custom field values, rejecting one of the wrong type', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = ['team_id' => $user->current_team_id];
    $customer = CustomerEloquentModel::factory()->create($team);
    $text = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contract)->create($team);
    $number = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Contract)->ofType(CustomFieldTypeEnum::Number)->create([...$team, 'name' => 'Seats']);
    $contract = ['title' => 'Managed services', 'type' => 'msa', 'status' => 'active'];

    actingAs($user)
        ->post(route('contracts.store', $customer->id), [...$contract, 'custom_fields' => [$number->id => 'many']])
        ->assertSessionHasErrors(["custom_fields.{$number->id}" => 'The Seats field must be a number.']);

    actingAs($user)
        ->post(route('contracts.store', $customer->id), [...$contract, 'custom_fields' => [$text->id => 'North', $number->id => '25']])
        ->assertSessionHasNoErrors();

    expect(ContractEloquentModel::query()->withoutGlobalScopes()->sole()->custom_fields)->toEqual([$text->id => 'North', $number->id => 25]);
});

it('adds a contract with its signed copy attached', function (): void {
    Storage::fake('local');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->post(route('contracts.store', $customer->id), [
            'title' => 'Managed services',
            'type' => 'msa',
            'status' => 'active',
            'files' => [UploadedFile::fake()->create('signed.pdf', 50, 'application/pdf')],
        ])
        ->assertSessionHasNoErrors();

    expect(AttachmentEloquentModel::query()->sole())
        ->attachable_type->toBe('contract')
        ->attachable_id->toBe(ContractEloquentModel::query()->withoutGlobalScopes()->sole()->id)
        ->name->toBe('signed.pdf');
});

it('rejects a file it does not take and adds no contract', function (): void {
    Storage::fake('local');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->post(route('contracts.store', $customer->id), [
            'title' => 'Managed services',
            'type' => 'msa',
            'status' => 'active',
            'files' => [UploadedFile::fake()->create('setup.exe', 50, 'application/x-msdownload')],
        ])
        ->assertSessionHasErrors(['files.0' => 'Upload images, PDFs, Office documents, text, CSV or zip files.']);

    expect(ContractEloquentModel::query()->withoutGlobalScopes()->exists())->toBeFalse()
        ->and(AttachmentEloquentModel::query()->exists())->toBeFalse();
});

it('adds no contract, and keeps none of its documents, when one of them cannot be stored', function (): void {
    $disk = filesDiskRefusingWritesAfter(1);
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->post(route('contracts.store', $customer->id), [
            'title' => 'Managed services',
            'type' => 'msa',
            'status' => 'active',
            'files' => [
                UploadedFile::fake()->create('signed.pdf', 50, 'application/pdf'),
                UploadedFile::fake()->create('schedule.pdf', 50, 'application/pdf'),
            ],
        ])
        ->assertServerError();

    expect(ContractEloquentModel::query()->withoutGlobalScopes()->exists())->toBeFalse()
        ->and(AttachmentEloquentModel::query()->exists())->toBeFalse()
        ->and($disk->allFiles())->toBe([]);
});
