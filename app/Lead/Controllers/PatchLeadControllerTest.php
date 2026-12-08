<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceEloquentModel;
use App\Choice\ChoiceListEnum;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\Lead\LeadEloquentModel;
use App\Lead\Notifications\LeadAssignedNotification;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

function leadStatusId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, $name)->getId()->toString();
}

function lostReasonId(string $teamId, string $name): string
{
    return FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, $name)->getId()->toString();
}

it('changes only the fields sent, records their names and goes back', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Ada', 'last_name' => 'Byrne', 'email' => 'ada@northwind.test', 'organization' => 'Northwind', 'job_title' => 'Office manager']);

    actingAs($user)
        ->from(route('leads.index'))
        ->patch(route('leads.patch', $lead->id), ['job_title' => 'Buyer', 'email' => ''])
        ->assertSessionHasNoErrors()
        ->assertRedirectToRoute('leads.index');

    expect($lead->fresh())
        ->first_name->toBe('Ada')
        ->last_name->toBe('Byrne')
        ->organization->toBe('Northwind')
        ->job_title->toBe('Buyer')
        ->email->toBeNull()
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadUpdated->value)->sole())
        ->subject_id->toBe($lead->id)
        ->details->toEqual(['name' => 'Ada Byrne', 'fields' => ['Email', 'Job title']]);
});

it('records a change of status, and clears the lost reason when the lead leaves a lost status', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $lead = LeadEloquentModel::factory()->create([
        'team_id' => $teamId,
        'first_name' => 'Ada',
        'last_name' => 'Byrne',
        'status_id' => leadStatusId($teamId, 'Unqualified'),
        'lost_reason_id' => lostReasonId($teamId, 'Other'),
        'lost_notes' => 'Went quiet',
    ]);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['status_id' => leadStatusId($teamId, 'Contacted')])
        ->assertSessionHasNoErrors();

    expect($lead->fresh())
        ->status_id->toBe(leadStatusId($teamId, 'Contacted'))
        ->lost_reason_id->toBeNull()
        ->lost_notes->toBeNull()
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadStatusChanged->value)->sole())
        ->details->toEqual(['name' => 'Ada Byrne', 'from' => 'Unqualified', 'to' => 'Contacted', 'reason' => null]);
});

it('moves a lead to a lost status with a reason, or with notes for the reason Other', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId]);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['status_id' => leadStatusId($teamId, 'Junk')])
        ->assertSessionHasErrors(['lost_reason_id' => 'Choose why the lead was lost.']);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['status_id' => leadStatusId($teamId, 'Junk'), 'lost_reason_id' => lostReasonId($teamId, 'Other')])
        ->assertSessionHasErrors(['lost_notes' => 'Say why the lead was lost.']);

    expect($lead->fresh()->status_id)->toBe(leadStatusId($teamId, 'New'));

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['status_id' => leadStatusId($teamId, 'Junk'), 'lost_reason_id' => lostReasonId($teamId, 'Other'), 'lost_notes' => 'Bought elsewhere'])
        ->assertSessionHasNoErrors();

    expect($lead->fresh())
        ->status_id->toBe(leadStatusId($teamId, 'Junk'))
        ->lost_reason_id->toBe(lostReasonId($teamId, 'Other'))
        ->lost_notes->toBe('Bought elsewhere');
});

it('keeps a lost lead lost when another field changes', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'status_id' => leadStatusId($teamId, 'Junk'), 'lost_reason_id' => lostReasonId($teamId, 'Budget')]);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['phone' => '9000 0000'])
        ->assertSessionHasNoErrors();

    expect($lead->fresh())
        ->phone->toBe('9000 0000')
        ->lost_reason_id->toBe(lostReasonId($teamId, 'Budget'));
});

it("keeps a lead's status once it is archived, but won't move another lead to it", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $nurture = leadStatusId($teamId, 'Nurture');
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'status_id' => $nurture]);
    $other = LeadEloquentModel::factory()->create(['team_id' => $teamId]);
    ChoiceEloquentModel::query()->whereKey($nurture)->update(['archived_at' => now()]);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['industry' => 'Retail'])
        ->assertSessionHasNoErrors();

    actingAs($user)
        ->patch(route('leads.patch', $other->id), ['status_id' => $nurture])
        ->assertSessionHasErrors(['status_id' => "Choose one of your team's lead statuses."]);
});

it('records a new owner and tells them, unless they gave it to themselves', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teammate = UserEloquentModel::factory()->inTeam($user->current_team_id)->create(['name' => 'Kim Lowe']);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Ada', 'last_name' => 'Byrne']);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['owner_id' => $teammate->id])
        ->assertSessionHasNoErrors();

    expect($lead->fresh()->owner_id)->toBe($teammate->id)
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadAssigned->value)->sole()->details)
        ->toEqual(['name' => 'Ada Byrne', 'assignee' => 'Kim Lowe']);
    Notification::assertSentTo($teammate, LeadAssignedNotification::class);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['owner_id' => $user->id])
        ->assertSessionHasNoErrors();

    Notification::assertNotSentTo($user, LeadAssignedNotification::class);
});

it('sets one custom field value, leaving the others as they are', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $kept = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->create(['team_id' => $teamId]);
    $set = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->select(['Hot', 'Cold'])->create(['team_id' => $teamId, 'name' => 'Temperature']);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'custom_fields' => [$kept->id => 'kept']]);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['custom_fields' => [$set->id => 'nope']])
        ->assertSessionHasErrors(["custom_fields.{$set->id}" => 'The selected Temperature is invalid.']);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), ['custom_fields' => [$set->id => $set->options[0]['id']]])
        ->assertSessionHasNoErrors();

    expect($lead->fresh()->custom_fields)->toEqual([$kept->id => 'kept', $set->id => $set->options[0]['id']]);
});

it('checks a change with the rules of the new-lead form', function (array $change, string $field): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Ada', 'organization' => null]);

    actingAs($user)
        ->patch(route('leads.patch', $lead->id), $change)
        ->assertSessionHasErrors($field);

    expect($lead->fresh()->first_name)->toBe('Ada');
})->with([
    'no first name and no organisation' => [['first_name' => ''], 'first_name'],
    'an email that is not one' => [['email' => 'nope'], 'email'],
    'an owner outside the team' => [fn (): array => ['owner_id' => UserEloquentModel::factory()->create()->id], 'owner_id'],
]);

it("returns not found for another team's lead", function (): void {
    $other = LeadEloquentModel::factory()->create(['first_name' => 'Theirs']);

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->patch(route('leads.patch', $other->id), ['first_name' => 'Mine'])
        ->assertNotFound();

    expect($other->fresh()->first_name)->toBe('Theirs');
});

it('forbids someone an access rule stops from updating leads', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['update']]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id, 'first_name' => 'Ada']);

    actingAs($member)
        ->patch(route('leads.patch', $lead->id), ['first_name' => 'Renamed'])
        ->assertForbidden();

    expect($lead->fresh()->first_name)->toBe('Ada');
});

it('requires authentication', function (): void {
    $lead = LeadEloquentModel::factory()->create(['first_name' => 'Ada']);

    patch(route('leads.patch', $lead->id), ['first_name' => 'Renamed'])->assertRedirect(route('login'));

    expect($lead->fresh()->first_name)->toBe('Ada');
});
