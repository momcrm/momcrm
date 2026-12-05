<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\BankAccount\BankAccountEloquentModel;
use App\BankRule\BankRuleEloquentModel;
use App\BankTransaction\BankTransactionEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Http\UploadedFile;

use function Pest\Laravel\actingAs;

function bank_statement(string $csv, string $name = 'statement.csv'): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, $csv);
}

it('imports the money that came in, skips money out, and skips what is already in when imported again', function (): void {
    $member = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $member->current_team_id]);
    $csv = "Date,Description,Amount\n13/11/2025,Direct Credit 062000 HARBOUR DENTAL,250.00\n14/11/2025,Card purchase,-20.00\n";

    actingAs($member)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement($csv)]])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 new deposit imported. 1 payment out skipped.']);

    expect(BankTransactionEloquentModel::query()->sole())
        ->team_id->toBe($member->current_team_id)
        ->bank_account_id->toBe($account->id)
        ->amount_in_cents->toBe(25000)
        ->description->toBe('Direct Credit 062000 HARBOUR DENTAL')
        ->and($account->fresh()->last_imported_at)->not->toBeNull();

    actingAs($member)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement($csv."15/11/2025,Deposit,40.00\n")]])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 new deposit imported. 1 was already in; 1 payment out skipped.']);

    expect(BankTransactionEloquentModel::query()->count())->toBe(2);
});

it('asks for the columns of a file it cannot read alone, and keeps them for the next file', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $csv = "13/11/2025,\"+250.00\",\"Direct Credit HARBOUR DENTAL\",\"+1250.00\"\n";

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement($csv, 'cba.csv')]])
        ->assertSessionHasNoErrors()
        ->assertInertiaFlash('statementColumns.file', 'cba.csv');

    expect(BankTransactionEloquentModel::query()->count())->toBe(0);

    $columns = ['has_header' => false, 'date' => 0, 'description' => [2], 'amount' => 1, 'credit' => null, 'debit' => null, 'date_order' => 'dmy'];

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement($csv, 'cba.csv')], 'columns' => $columns])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 new deposit imported.']);

    expect($account->fresh()->csv_columns)->toMatchArray([...$columns, 'layout' => 'columns:4']);

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement("14/11/2025,\"+40.00\",\"Deposit\",\"+1290.00\"\n")]])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 new deposit imported.']);
});

it('imports nothing when one of the files cannot be read', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [
            bank_statement("Date,Description,Amount\n13/11/2025,Deposit,10.00\n"),
            bank_statement("Date,Description,Amount\n", 'empty.csv'),
        ]])
        ->assertSessionHasErrors(['files' => 'empty.csv: no transactions were found in it. Check it is a statement exported as CSV.']);

    expect(BankTransactionEloquentModel::query()->count())->toBe(0);
});

it("refuses another team's account and files that aren't statements", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => BankAccountEloquentModel::factory()->create()->id, 'files' => [bank_statement("Date,Description,Amount\n")]])
        ->assertSessionHasErrors('bank_account_id');

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [UploadedFile::fake()->create('statement.pdf', 10)]])
        ->assertSessionHasErrors('files.0');
});

it('lets members import by default, and refuses them when a rule says so', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Member)->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement("Date,Description,Amount\n13/11/2025,Deposit,10.00\n")]])
        ->assertSessionHasNoErrors();

    expect(BankTransactionEloquentModel::query()->count())->toBe(1);

    AccessRuleEloquentModel::factory()->create([
        'team_id' => $owner->current_team_id,
        'name' => 'Only admins import bank feeds',
        'effect' => 'deny',
        'resources' => ['bank_transaction'],
        'actions' => ['import'],
        'conditions' => [['attribute' => 'subject.team_role', 'operator' => 'equals', 'value' => 'member']],
    ]);

    actingAs($member)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement("Date,Description,Amount\n14/11/2025,Deposit,10.00\n")]])
        ->assertForbidden();
});

it('imports an OFX statement, whatever the file is called', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $ofx = "OFXHEADER:100\n<OFX><CURDEF>AUD\n<STMTTRN>\n<DTPOSTED>20251113\n<TRNAMT>250.00\n<FITID>F1\n<NAME>HARBOUR DENTAL\n</STMTTRN></OFX>";

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement($ofx, 'export.qfx')]])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '1 new deposit imported.']);

    expect(BankTransactionEloquentModel::query()->sole())
        ->external_id->toBe('ofx:F1')
        ->description->toBe('HARBOUR DENTAL');
});

it('works out the customer of each deposit it imports', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'name' => 'Harbour Dental']);

    actingAs($owner)->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [
        bank_statement("Date,Description,Amount\n13/11/2025,Direct Credit 062000 HARBOUR DENTAL,250.00\n14/11/2025,Direct Credit 062000 SOMEONE ELSE,40.00\n"),
    ]]);

    expect(BankTransactionEloquentModel::query()->orderBy('posted_on')->get(['customer_id', 'matched_by'])->toArray())->toBe([
        ['customer_id' => $customer->id, 'matched_by' => 'name'],
        ['customer_id' => null, 'matched_by' => null],
    ]);
});

it('imports a deposit a hide rule applies to as hidden', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    BankRuleEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'kind' => 'hide', 'contains' => 'transfer from savings']);

    actingAs($owner)->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [
        bank_statement("Date,Description,Amount\n13/11/2025,TRANSFER FROM SAVINGS 1234,500.00\n14/11/2025,Deposit,40.00\n"),
    ]]);

    expect(BankTransactionEloquentModel::query()->whereNotNull('hidden_at')->pluck('description')->all())->toBe(['TRANSFER FROM SAVINGS 1234']);
});

it('imports a BPAY biller file into a BPAY account, matching each payment by its reference number', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'kind' => 'bpay']);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'number' => 42]);
    $csv = "Customer Reference Number,Amount,Transaction Reference Number,Date Payment Accepted,Payer Name,Transaction Type\n"
        ."422,1250.00,TRN1,20251113,GLENDA CITIZEN,0\n"
        ."423,40.00,TRN2,20251113,SOMEONE,0\n";

    actingAs($owner)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement($csv, 'bpay.csv')]])
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => '2 new deposits imported.']);

    expect(BankTransactionEloquentModel::query()->orderBy('external_id')->get(['crn', 'customer_id', 'matched_by'])->toArray())->toBe([
        ['crn' => '422', 'customer_id' => $customer->id, 'matched_by' => 'crn'],
        ['crn' => '423', 'customer_id' => null, 'matched_by' => null],
    ]);
});

it('records the import against the bank account, as its lines get no audit row each', function (): void {
    $member = UserEloquentModel::factory()->withPersonalTeam()->create();
    $account = BankAccountEloquentModel::factory()->create(['team_id' => $member->current_team_id, 'name' => 'Everyday']);
    $csv = "Date,Description,Amount\n13/11/2025,Direct Credit 062000 HARBOUR DENTAL,250.00\n14/11/2025,Card purchase,-20.00\n";

    actingAs($member)
        ->post(route('bank-feeds.import'), ['bank_account_id' => $account->id, 'files' => [bank_statement($csv, 'november.csv')]])
        ->assertSessionHasNoErrors();

    $activity = ActivityEloquentModel::query()->where('type', 'bank_statement_imported')->sole();

    expect($activity->user_id)->toBe($member->id)
        ->and($activity->team_id)->toBe($member->current_team_id)
        ->and($activity->subject_id)->toBe($account->id)
        ->and($activity->details)->toEqual(['name' => 'Everyday', 'fields' => ['november.csv'], 'imported' => 1, 'already_imported' => 0]);
});
