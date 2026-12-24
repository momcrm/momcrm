<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Date;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

it("unsubscribes the lead's address, saying who did it", function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => ' Ada@Example.com ']);

    actingAs($user)
        ->from(route('leads.show', $lead->id))
        ->put(route('leads.email-preference.update', $lead->id), ['status' => 'unsubscribed'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('leads.show', $lead->id));

    $preference = EmailPreferenceEloquentModel::query()->sole();

    expect($preference->only(['team_id', 'email', 'status', 'source', 'changed_by']))->toEqual([
        'team_id' => $user->current_team_id,
        'email' => 'ada@example.com',
        'status' => 'unsubscribed',
        'source' => 'staff',
        'changed_by' => $user->id,
    ])->and($preference->status_changed_at?->toDateTimeString())->toBe('2026-12-24 09:00:00')
        ->and($preference->token)->toMatch('/^[A-Za-z0-9]{40}$/');
});

it('changes the preference the address already has', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed(EmailPreferenceSourceEnum::Staff)->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);

    actingAs($user)->put(route('leads.email-preference.update', $lead->id), ['status' => 'subscribed'])->assertSessionHasNoErrors();

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(1)
        ->and($preference->fresh()->only(['status', 'source', 'token']))->toEqual(['status' => 'subscribed', 'source' => 'staff', 'token' => $preference->token]);
});

it('will not subscribe someone who unsubscribed themselves', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);

    actingAs($user)
        ->put(route('leads.email-preference.update', $lead->id), ['status' => 'subscribed'])
        ->assertSessionHasErrors(['status' => 'They unsubscribed themselves or reported an email as spam, so only they can subscribe again. Send them their preferences link.']);

    expect($preference->fresh()->only(['status', 'source']))->toEqual(['status' => 'unsubscribed', 'source' => 'person']);
});

it('needs an email address and a status it knows', function (?string $email, mixed $status, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => $email]);

    actingAs($user)
        ->put(route('leads.email-preference.update', $lead->id), ['status' => $status])
        ->assertSessionHasErrors(['status' => $message]);

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(0);
})->with([
    'no address' => [null, 'unsubscribed', 'Add an email address first.'],
    'no status' => ['ada@example.com', null, 'The status field is required.'],
    'another status' => ['ada@example.com', 'paused', 'The selected status is invalid.'],
]);

it("returns not found for another team's lead", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['email' => 'ada@example.com']);

    actingAs($user)->put(route('leads.email-preference.update', $lead->id), ['status' => 'unsubscribed'])->assertNotFound();

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(0);
});

it('forbids someone an access rule stops from updating leads', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $user->current_team_id, 'resources' => ['lead'], 'actions' => ['update']]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);

    actingAs($member)->put(route('leads.email-preference.update', $lead->id), ['status' => 'unsubscribed'])->assertForbidden();

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(0);
});

it('asks a guest to log in', function (): void {
    put(route('leads.email-preference.update', LeadEloquentModel::factory()->create()->id), ['status' => 'unsubscribed'])->assertRedirect(route('login'));
});
