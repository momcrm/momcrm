<?php

declare(strict_types=1);

use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it("lists the team's segments by name with who saved them", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Ada Byrne']);
    SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Newsletter', 'created_by' => $user->id]);
    SegmentEloquentModel::factory()->ofContacts()->create(['team_id' => $user->current_team_id, 'name' => 'Decision makers']);
    SegmentEloquentModel::factory()->create(['name' => 'Another team']);

    actingAs($user)
        ->get(route('segments.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('segments/index')
            ->has('segments', 2)
            ->where('segments.0.name', 'Decision makers')
            ->where('segments.0.target', 'contact')
            ->where('segments.0.target_label', 'Contacts')
            ->where('segments.0.created_by_name', null)
            ->where('segments.1.name', 'Newsletter')
            ->where('segments.1.target_label', 'Leads')
            ->where('segments.1.created_by_name', 'Ada Byrne'),
        );
});

it('counts the leads a segment matches now, and the addresses they can be emailed at', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    SegmentEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Nobody owns', 'filters' => ['owner' => 'none']]);

    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'ada@example.com']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => ' ADA@example.com']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'kim@example.com']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'out@example.com']);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => null]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'owned@example.com', 'owner_id' => $user->id]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'converted@example.com', 'converted_at' => now()]);
    LeadEloquentModel::factory()->create(['email' => 'elsewhere@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $teamId, 'email' => 'out@example.com']);
    EmailPreferenceEloquentModel::factory()->subscribed()->create(['team_id' => $teamId, 'email' => 'kim@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['email' => 'ada@example.com']);

    actingAs($user)
        ->get(route('segments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('segments.0.people', 5)
            ->where('segments.0.emailable', 2),
        );
});

it('counts the contacts a segment matches', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $customerId = CustomerEloquentModel::factory()->create(['team_id' => $teamId])->id;
    SegmentEloquentModel::factory()->ofContacts()->create(['team_id' => $teamId, 'filters' => ['portal' => '1']]);

    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'portal_access' => true, 'email' => 'sam@example.com']);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'portal_access' => true, 'email' => 'out@example.com']);
    ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customerId, 'portal_access' => false, 'email' => 'no-portal@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $teamId, 'email' => 'out@example.com']);

    actingAs($user)
        ->get(route('segments.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('segments.0.people', 2)
            ->where('segments.0.emailable', 1),
        );
});

it('asks a guest to log in', function (): void {
    get(route('segments.index'))->assertRedirect(route('login'));
});
