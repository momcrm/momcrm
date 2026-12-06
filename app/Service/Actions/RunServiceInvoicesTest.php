<?php

declare(strict_types=1);

use App\Charge\ChargeEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\Invoice\Notifications\InvoiceNotification;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Rate\RateEloquentModel;
use App\Service\Actions\RunServiceInvoices;
use App\Service\ServiceEloquentModel;
use App\Team\TeamEloquentModel;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\Notifications\Dispatcher;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\artisan;

function invoiceRunSetup(): array
{
    $team = TeamEloquentModel::factory()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'name' => 'Acme']);
    $rate = RateEloquentModel::factory()->priced(['AUD' => 3000])->create(['team_id' => $team->id]);

    return [$team, $customer, $rate];
}

it('drafts one invoice per customer, with a line for each period due, priced from the rate', function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    $backup = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => 'Backup', 'quantity' => 2, 'billing_starts_on' => '2026-11-19']);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => 'Hosting', 'billing_starts_on' => '2026-12-01']);

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'))['drafted'])->toBe(1);

    $invoice = InvoiceEloquentModel::query()->withoutGlobalScopes()->sole();
    expect($invoice)
        ->customer_id->toBe($customer->id)
        ->status->toBe('draft')
        ->and($invoice->issued_on->toDateString())->toBe('2026-12-02')
        ->and($invoice->due_on->toDateString())->toBe('2026-12-16');

    $lines = InvoiceItemEloquentModel::query()->withoutGlobalScopes()->orderBy('position')->get();
    expect($lines->map(fn (InvoiceItemEloquentModel $line): array => [$line->description, $line->quantity, $line->unit_price_in_cents, $line->rental_starts_on->toDateString(), $line->rental_ends_on->toDateString()])->all())
        ->toBe([
            ['Backup · 19 Nov 2026 – 30 Nov 2026', 2, 1200, '2026-11-19', '2026-11-30'],
            ['Backup · 1 Dec 2026 – 31 Dec 2026', 2, 3000, '2026-12-01', '2026-12-31'],
            ['Hosting · 1 Dec 2026 – 31 Dec 2026', 1, 3000, '2026-12-01', '2026-12-31'],
        ])
        ->and($lines->first()->service_id)->toBe($backup->id);
});

it("bills a customer in their currency, at the rate's price in it, leaving out services with no price in it", function (): void {
    [$team] = invoiceRunSetup();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'currency' => 'USD']);
    $both = RateEloquentModel::factory()->priced(['AUD' => 3000, 'USD' => 2000])->create(['team_id' => $team->id]);
    $audOnly = RateEloquentModel::factory()->priced(['AUD' => 3000])->create(['team_id' => $team->id]);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $both->id, 'name' => 'Backup', 'billing_starts_on' => '2026-12-01']);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $audOnly->id, 'name' => 'Hosting', 'billing_starts_on' => '2026-12-01']);

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'))['drafted'])->toBe(1)
        ->and(InvoiceEloquentModel::query()->withoutGlobalScopes()->sole()->currency)->toBe('USD')
        ->and(InvoiceItemEloquentModel::query()->withoutGlobalScopes()->get(['description', 'unit_price_in_cents'])->toArray())
        ->toBe([['description' => 'Backup · 1 Dec 2026 – 31 Dec 2026', 'unit_price_in_cents' => 2000]]);
});

it('makes nothing new when run again, but bills again what a voided invoice billed', function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01']);
    $day = CarbonImmutable::parse('2026-12-02');

    RunServiceInvoices::on($day);
    expect(RunServiceInvoices::on($day)['drafted'])->toBe(0);

    InvoiceEloquentModel::query()->withoutGlobalScopes()->update(['status' => 'void']);

    expect(RunServiceInvoices::on($day)['drafted'])->toBe(1)
        ->and(InvoiceEloquentModel::query()->withoutGlobalScopes()->count())->toBe(2);
});

it('leaves out what is not billed', function (Closure $make): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    $make($team, $customer, $rate);

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'))['drafted'])->toBe(0);
})->with([
    'an excluded customer' => [fn ($team, $customer, $rate) => ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'billing_type' => 'excluded'])->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01'])],
    'an inactive customer' => [fn ($team, $customer, $rate) => ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'status' => 'inactive'])->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01'])],
    'an inactive service' => [fn ($team, $customer, $rate) => ServiceEloquentModel::factory()->inactive()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01'])],
    'an archived service' => [fn ($team, $customer, $rate) => ServiceEloquentModel::factory()->archived()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01'])],
    'a service with no rate' => [fn ($team, $customer, $rate) => ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => null, 'billing_starts_on' => '2026-12-01'])],
    'a service starting later' => [fn ($team, $customer, $rate) => ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2027-01-01'])],
]);

it('runs from the command for one team on a given day', function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    [$other, $otherCustomer, $otherRate] = invoiceRunSetup();
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01']);
    ServiceEloquentModel::factory()->create(['team_id' => $other->id, 'customer_id' => $otherCustomer->id, 'rate_id' => $otherRate->id, 'billing_starts_on' => '2026-12-01']);

    artisan('services:invoice', ['--date' => '2026-12-02', '--team' => $team->id])
        ->expectsOutputToContain('1 invoice drafted.')
        ->assertSuccessful();

    expect(InvoiceEloquentModel::query()->withoutGlobalScopes()->sole()->team_id)->toBe($team->id);
});

it("dues each draft by its customer's payment terms", function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    $team->update(['days_to_pay' => 30]);
    $quick = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'days_to_pay' => 7]);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01']);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $quick->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01']);

    RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'));

    expect(InvoiceEloquentModel::query()->withoutGlobalScopes()->pluck('due_on', 'customer_id')->map(fn ($due): string => $due->toDateString())->all())
        ->toEqual([$customer->id => '2027-01-01', $quick->id => '2026-12-09']);
});

it("adds a customer's waiting one-off charges, even with no services, and bills each once", function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => 'Backup', 'billing_starts_on' => '2026-12-01']);
    ChargeEloquentModel::factory()->forCustomer($customer)->create(['description' => 'Laptop setup', 'quantity' => 2, 'unit_price_in_cents' => 35000, 'charged_on' => '2026-11-20']);
    ChargeEloquentModel::factory()->forCustomer($customer)->create(['description' => 'Next month', 'charged_on' => '2026-12-10']);
    $chargesOnly = CustomerEloquentModel::factory()->create(['team_id' => $team->id]);
    ChargeEloquentModel::factory()->forCustomer($chargesOnly)->create(['description' => 'Call-out', 'unit_price_in_cents' => 9500, 'charged_on' => '2026-11-28']);
    $excluded = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'billing_type' => 'excluded']);
    ChargeEloquentModel::factory()->forCustomer($excluded)->create(['charged_on' => '2026-11-28']);

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'))['drafted'])->toBe(2)
        ->and(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'))['drafted'])->toBe(0);

    $lines = InvoiceItemEloquentModel::query()->withoutGlobalScopes()->whereNotNull('charge_id')->orderBy('description')->get(['description', 'quantity', 'unit_price_in_cents']);
    expect($lines->toArray())->toBe([
        ['description' => 'Call-out', 'quantity' => 1, 'unit_price_in_cents' => 9500],
        ['description' => 'Laptop setup', 'quantity' => 2, 'unit_price_in_cents' => 35000],
    ]);
});

it('bills a charge again once the invoice it was on is voided', function (): void {
    [$team, $customer] = invoiceRunSetup();
    $charge = ChargeEloquentModel::factory()->forCustomer($customer)->create(['charged_on' => '2026-11-20']);
    RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'));
    InvoiceEloquentModel::query()->withoutGlobalScopes()->update(['status' => 'void']);

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'))['drafted'])->toBe(1)
        ->and(InvoiceItemEloquentModel::query()->withoutGlobalScopes()->where('charge_id', $charge->id)->count())->toBe(2);
});

it('bills a service period waiting from Single Service Billing once, as its own line, and the period again once that line is deleted', function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    $service = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => 'Backup', 'billing_starts_on' => '2026-12-01']);
    $waiting = ChargeEloquentModel::factory()->forCustomer($customer)->create([
        'service_id' => $service->id, 'description' => 'Backup · December', 'unit_price_in_cents' => 2500,
        'charged_on' => '2026-12-01', 'rental_starts_on' => '2026-12-01', 'rental_ends_on' => '2026-12-31',
    ]);

    RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'));

    expect(InvoiceItemEloquentModel::query()->withoutGlobalScopes()->get(['description', 'unit_price_in_cents', 'service_id', 'charge_id'])->toArray())->toBe([
        ['description' => 'Backup · December', 'unit_price_in_cents' => 2500, 'service_id' => $service->id, 'charge_id' => $waiting->id],
    ]);

    InvoiceEloquentModel::query()->withoutGlobalScopes()->update(['status' => 'void']);
    $waiting->delete();
    RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'));

    $draft = InvoiceEloquentModel::query()->withoutGlobalScopes()->where('status', 'draft')->sole();
    expect(InvoiceItemEloquentModel::query()->withoutGlobalScopes()->where('invoice_id', $draft->id)->pluck('description')->all())->toBe(['Backup · 1 Dec 2026 – 31 Dec 2026']);
});

it('drafts nothing for a suspended team until it is reactivated', function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01']);
    $team->forceFill(['suspended_at' => now()])->save();

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'))['drafted'])->toBe(0)
        ->and(InvoiceEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);

    $team->forceFill(['suspended_at' => null])->save();

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-03'))['drafted'])->toBe(1);
});

it('emails the invoices of companies billed automatically to the contacts who get invoices, and leaves the rest as drafts', function (): void {
    Notification::fake();
    [$team, $manual, $rate] = invoiceRunSetup();
    $automatic = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'billing_type' => 'automatic']);
    $nobody = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'billing_type' => 'automatic', 'name' => 'Quiet Co']);
    ContactEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $automatic->id, 'email' => 'accounts@auto.example', 'receives_invoices' => true]);
    ContactEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $automatic->id, 'email' => 'boss@auto.example', 'is_primary' => true]);
    ContactEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $manual->id, 'email' => 'accounts@manual.example', 'receives_invoices' => true]);
    ContactEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $nobody->id, 'email' => null, 'receives_invoices' => true]);

    foreach ([$manual, $automatic, $nobody] as $customer) {
        ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-12-01']);
    }

    artisan('services:invoice', ['--date' => '2026-12-02'])
        ->expectsOutputToContain('2 invoices drafted.')
        ->expectsOutputToContain('1 invoice sent.')
        ->expectsOutputToContain('Left as drafts, as no contact with an email gets invoices: Quiet Co.')
        ->assertSuccessful();

    $invoices = InvoiceEloquentModel::query()->withoutGlobalScopes()->get()->keyBy('customer_id');
    expect($invoices[$automatic->id])->status->toBe('sent')->emailed_at->not->toBeNull()
        ->and($invoices[$manual->id])->status->toBe('draft')->emailed_at->toBeNull()
        ->and($invoices[$nobody->id])->status->toBe('draft')->emailed_at->toBeNull();

    Notification::assertSentOnDemandTimes(InvoiceNotification::class, 1);
    Notification::assertSentOnDemand(InvoiceNotification::class, fn (InvoiceNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === ['accounts@auto.example']
        && $notification->document->invoice->getId()->toString() === $invoices[$automatic->id]->id);

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02')))->toBe(['drafted' => 0, 'sent' => 0, 'unsent' => []]);
    Notification::assertSentOnDemandTimes(InvoiceNotification::class, 1);
});

it("emails the other companies' invoices when one can't be emailed, and reports it", function (): void {
    Exceptions::fake();
    [$team, , $rate] = invoiceRunSetup();
    $sentTo = new ArrayObject;
    Notification::swap(new class($sentTo) implements Dispatcher
    {
        public function __construct(private ArrayObject $sentTo) {}

        public function send($notifiables, $notification): void
        {
            $this->sendNow($notifiables, $notification);
        }

        public function sendNow($notifiables, $notification, ?array $channels = null): void
        {
            $emails = $notifiables->routes['mail'];

            if ($emails === ['down@broken.example']) {
                throw new RuntimeException('The mail server is down.');
            }

            $this->sentTo->append($emails);
        }
    });

    foreach (['A broken' => 'down@broken.example', 'B working' => 'accounts@working.example'] as $name => $email) {
        $customer = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'billing_type' => 'automatic']);
        ContactEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'email' => $email, 'receives_invoices' => true]);
        ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => $name, 'billing_starts_on' => '2026-12-01']);
    }

    expect(RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02')))->toBe(['drafted' => 1, 'sent' => 1, 'unsent' => []])
        ->and($sentTo->getArrayCopy())->toBe([['accounts@working.example']])
        ->and(InvoiceEloquentModel::query()->withoutGlobalScopes()->whereNotNull('emailed_at')->count())->toBe(1);

    Exceptions::assertReported(fn (RuntimeException $exception): bool => $exception->getMessage() === 'The mail server is down.');
});

it('does not bill a service that does not renew by itself for periods starting after its expiry date, even before it is turned off', function (): void {
    [$team, $customer, $rate] = invoiceRunSetup();
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => 'Domain', 'billing_starts_on' => '2026-10-01', 'ends_on' => '2026-11-15']);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => 'Renewing', 'billing_starts_on' => '2026-12-01', 'ends_on' => '2026-12-01', 'auto_renew' => true]);

    RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'));

    expect(InvoiceItemEloquentModel::query()->withoutGlobalScopes()->orderBy('position')->pluck('description')->all())->toBe([
        'Domain · 1 Oct 2026 – 31 Oct 2026',
        'Domain · 1 Nov 2026 – 30 Nov 2026',
        'Renewing · 1 Dec 2026 – 31 Dec 2026',
    ]);
});
