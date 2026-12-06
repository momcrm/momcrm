<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\InvoiceItem\InvoiceItemEloquentModel;
use App\Rate\RateEloquentModel;
use App\Service\Actions\ExpireServices;
use App\Service\Actions\RunServiceInvoices;
use App\Service\ServiceEloquentModel;
use App\Team\TeamEloquentModel;
use Carbon\CarbonImmutable;

use function Pest\Laravel\artisan;

it('turns off a service that does not renew by itself once its expiry date has passed and all it owes is billed, as turning it off does', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $rate = RateEloquentModel::factory()->priced(['AUD' => 3000])->create(['team_id' => $team->id]);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $team->id]);
    $expired = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-11-01', 'ends_on' => '2026-12-01']);
    $lastDay = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'billing_starts_on' => '2026-11-01', 'ends_on' => '2026-12-02']);
    RunServiceInvoices::on(CarbonImmutable::parse('2026-12-02'));

    expect(ExpireServices::on(CarbonImmutable::parse('2026-12-02')))->toBe(['renewed' => 0, 'turned_off' => 1, 'left_on' => 0])
        ->and($expired->fresh()->status)->toBe('inactive')
        ->and($lastDay->fresh()->status)->toBe('active')
        ->and(ActivityEloquentModel::query()->withoutGlobalScopes()->where('type', 'service_deactivated')->pluck('subject_id')->all())->toBe([$expired->id]);
});

it('leaves on a service past its expiry date until the period it owes is billed, billing nothing after it, then turns it off', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $rate = RateEloquentModel::factory()->priced(['AUD' => 3000])->create(['team_id' => $team->id, 'prorates_first_month' => false]);
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $team->id]);
    $service = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $customer->id, 'rate_id' => $rate->id, 'name' => 'Domain', 'billing_starts_on' => '2026-12-10', 'ends_on' => '2026-12-20']);

    artisan('services:expire', ['--date' => '2026-12-21'])
        ->expectsOutputToContain('No services turned off.')
        ->expectsOutputToContain('1 expired service left on until what it owes up to its expiry date is billed.')
        ->assertSuccessful();
    expect($service->fresh()->status)->toBe('active');

    RunServiceInvoices::on(CarbonImmutable::parse('2027-01-02'));

    expect(InvoiceItemEloquentModel::query()->withoutGlobalScopes()->pluck('description')->all())->toBe(['Domain · 10 Dec 2026 – 31 Dec 2026'])
        ->and(ExpireServices::on(CarbonImmutable::parse('2027-01-02')))->toBe(['renewed' => 0, 'turned_off' => 1, 'left_on' => 0])
        ->and($service->fresh()->status)->toBe('inactive');
});

it('turns off an expired service nothing will bill: no rate, or a customer who is excluded from billing', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $excluded = CustomerEloquentModel::factory()->create(['team_id' => $team->id, 'billing_type' => 'excluded']);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'rate_id' => null, 'billing_starts_on' => '2026-11-01', 'ends_on' => '2026-11-30']);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'customer_id' => $excluded->id, 'billing_starts_on' => '2026-11-01', 'ends_on' => '2026-11-30']);

    expect(ExpireServices::on(CarbonImmutable::parse('2026-12-02')))->toBe(['renewed' => 0, 'turned_off' => 2, 'left_on' => 0]);
});

it('moves on the expiry date of a service that renews by itself by its billing period, past every one it missed, and keeps it on', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $quarterly = RateEloquentModel::factory()->create(['team_id' => $team->id, 'billing_period_in_months' => 3]);
    $yearly = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'auto_renew' => true, 'billing_period_in_months' => 12, 'ends_on' => '2026-12-01']);
    $byRate = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'auto_renew' => true, 'rate_id' => $quarterly->id, 'billing_period_in_months' => null, 'ends_on' => '2026-05-20']);
    $monthlyNoRate = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'auto_renew' => true, 'rate_id' => null, 'billing_period_in_months' => null, 'ends_on' => '2026-08-15']);

    expect(ExpireServices::on(CarbonImmutable::parse('2026-12-02')))->toBe(['renewed' => 3, 'turned_off' => 0, 'left_on' => 0])
        ->and($yearly->fresh())->ends_on->toDateString()->toBe('2027-12-01')->status->toBe('active')->auto_renew->toBeTrue()
        ->and($byRate->fresh()->ends_on->toDateString())->toBe('2027-02-20')
        ->and($monthlyNoRate->fresh()->ends_on->toDateString())->toBe('2026-12-15');
});

it('leaves alone services with no expiry date, or that are off, archived or of a suspended team', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $suspended = TeamEloquentModel::factory()->create();
    $suspended->forceFill(['suspended_at' => now()])->save();
    $services = [
        ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'ends_on' => null]),
        ServiceEloquentModel::factory()->inactive()->create(['team_id' => $team->id, 'ends_on' => '2026-11-01']),
        ServiceEloquentModel::factory()->archived()->create(['team_id' => $team->id, 'ends_on' => '2026-11-01']),
        ServiceEloquentModel::factory()->create(['team_id' => $suspended->id, 'ends_on' => '2026-11-01']),
        ServiceEloquentModel::factory()->create(['team_id' => $suspended->id, 'auto_renew' => true, 'ends_on' => '2026-11-01']),
    ];
    $before = array_map(fn (ServiceEloquentModel $service): array => $service->fresh()->only(['status', 'ends_on', 'auto_renew']), $services);

    expect(ExpireServices::on(CarbonImmutable::parse('2026-12-02')))->toBe(['renewed' => 0, 'turned_off' => 0, 'left_on' => 0])
        ->and(array_map(fn (ServiceEloquentModel $service): array => $service->fresh()->only(['status', 'ends_on', 'auto_renew']), $services))->toEqual($before);
});

it('changes nothing when run again, from the command', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $renewing = ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'auto_renew' => true, 'billing_period_in_months' => 1, 'ends_on' => '2026-11-30']);
    ServiceEloquentModel::factory()->create(['team_id' => $team->id, 'rate_id' => null, 'ends_on' => '2026-11-30']);

    artisan('services:expire', ['--date' => '2026-12-02'])
        ->expectsOutputToContain('1 service renewed.')
        ->expectsOutputToContain('1 service turned off.')
        ->assertSuccessful();

    artisan('services:expire', ['--date' => '2026-12-02'])
        ->expectsOutputToContain('No services renewed.')
        ->expectsOutputToContain('No services turned off.')
        ->assertSuccessful();

    expect($renewing->fresh()->ends_on->toDateString())->toBe('2026-12-30')
        ->and(ActivityEloquentModel::query()->withoutGlobalScopes()->where('type', 'service_deactivated')->count())->toBe(1);
});
