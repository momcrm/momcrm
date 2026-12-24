<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\postJson;

it("gives the link to the lead's preferences page, making it the first time", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'Ada@Example.com']);

    $url = actingAs($user)->postJson(route('leads.email-preference.link', $lead->id))->assertOk()->json('url');

    $preference = EmailPreferenceEloquentModel::query()->sole();

    expect($url)->toBe(route('email-preferences.show', $preference->token))
        ->and($preference->only(['team_id', 'email', 'status', 'source', 'changed_by']))->toEqual([
            'team_id' => $user->current_team_id,
            'email' => 'ada@example.com',
            'status' => null,
            'source' => null,
            'changed_by' => null,
        ]);
});

it('gives the same link every time', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);

    actingAs($user)->postJson(route('leads.email-preference.link', $lead->id))->assertOk()->assertExactJson(['url' => route('email-preferences.show', $preference->token)]);

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(1)
        ->and($preference->fresh()->status)->toBe('unsubscribed');
});

it('has no link for a lead without an email address', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => null]);

    actingAs($user)->postJson(route('leads.email-preference.link', $lead->id))->assertJsonValidationErrors(['status' => 'Add an email address first.']);

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(0);
});

it("returns not found for another team's lead", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)->postJson(route('leads.email-preference.link', LeadEloquentModel::factory()->create(['email' => 'ada@example.com'])->id))->assertNotFound();
});

it('forbids someone an access rule stops from updating leads', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $user->current_team_id, 'resources' => ['lead'], 'actions' => ['update']]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);

    actingAs($member)->postJson(route('leads.email-preference.link', $lead->id))->assertForbidden();

    expect(EmailPreferenceEloquentModel::query()->count())->toBe(0);
});

it('refuses a guest', function (): void {
    postJson(route('leads.email-preference.link', LeadEloquentModel::factory()->create()->id))->assertUnauthorized();
});
