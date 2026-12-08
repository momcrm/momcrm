<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\Lead\LeadEloquentModel;
use App\Lead\Notifications\LeadAssignedNotification;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it("adds a lead in the team's default status at the top of its column, records it and opens it", function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $waiting = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'position' => 0]);

    $response = actingAs($user)->post(route('leads.store'), [
        'first_name' => 'Ada',
        'last_name' => 'Byrne',
        'email' => 'ada@northwind.test',
        'organization' => 'Northwind',
        'job_title' => '',
        'employees' => '11-50',
        'owner_id' => $user->id,
    ]);

    $lead = LeadEloquentModel::query()->whereKeyNot($waiting->id)->sole();
    $response->assertSessionHasNoErrors()->assertRedirectToRoute('leads.show', $lead->id);

    expect($lead)
        ->team_id->toBe($teamId)
        ->first_name->toBe('Ada')
        ->email->toBe('ada@northwind.test')
        ->job_title->toBeNull()
        ->employees->toBe('11-50')
        ->owner_id->toBe($user->id)
        ->status_id->toBe(FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'New')->getId()->toString())
        ->position->toBe(0)
        ->and($waiting->fresh()->position)->toBe(1)
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::LeadCreated->value)->sole())
        ->subject_type->toBe('lead')
        ->subject_id->toBe($lead->id)
        ->details->toEqual(['name' => 'Ada Byrne']);
    Notification::assertNothingSent();
});

it('tells the owner when someone else gives them the new lead', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teammate = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();

    actingAs($user)
        ->post(route('leads.store'), ['organization' => 'Northwind', 'owner_id' => $teammate->id])
        ->assertSessionHasNoErrors();

    $lead = LeadEloquentModel::query()->sole();

    Notification::assertSentTo($teammate, LeadAssignedNotification::class, fn (LeadAssignedNotification $notification): bool => $notification->toArray($teammate) === [
        'kind' => 'assignment',
        'team_id' => $user->current_team_id,
        'actor_id' => $user->id,
        'actor_name' => $user->name,
        'subject_type' => 'lead',
        'subject_id' => $lead->id,
        'number' => 0,
        'title' => 'Northwind',
        'project_name' => 'Leads',
        'message' => 'gave you a lead',
        'excerpt' => null,
    ]);
});

it('adds a lost lead with its reason, and sets custom fields', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $junk = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'Junk')->getId()->toString();
    $budget = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Budget')->getId()->toString();
    $budgetField = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->create(['team_id' => $teamId]);

    actingAs($user)
        ->post(route('leads.store'), ['first_name' => 'Ada', 'status_id' => $junk, 'lost_reason_id' => $budget, 'custom_fields' => [$budgetField->id => 'Small']])
        ->assertSessionHasNoErrors();

    expect(LeadEloquentModel::query()->sole())
        ->status_id->toBe($junk)
        ->lost_reason_id->toBe($budget)
        ->custom_fields->toEqual([$budgetField->id => 'Small']);
});

it('checks a new lead', function (Closure $values, array $errors): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->post(route('leads.store'), $values((string) $user->current_team_id))
        ->assertSessionHasErrors($errors);

    expect(LeadEloquentModel::query()->count())->toBe(0);
})->with([
    'neither a first name nor an organisation' => [fn (): array => ['last_name' => 'Byrne', 'organization' => ' '], ['first_name' => 'Give the lead a first name or an organisation.']],
    'an email that is not one' => [fn (): array => ['first_name' => 'Ada', 'email' => 'nope'], ['email']],
    'a website with no scheme' => [fn (): array => ['first_name' => 'Ada', 'website' => 'northwind.test'], ['website' => 'Enter the full website address, starting with https://.']],
    'a head count not on the list' => [fn (): array => ['first_name' => 'Ada', 'employees' => '12'], ['employees']],
    "another list's choice as a status" => [fn (string $teamId): array => ['first_name' => 'Ada', 'status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadSource, 'Referral')->getId()->toString()], ['status_id' => "Choose one of your team's lead statuses."]],
    "another team's source" => [fn (): array => ['first_name' => 'Ada', 'source_id' => FindChoice::byNameForTeam((string) UserEloquentModel::factory()->withPersonalTeam()->create()->current_team_id, ChoiceListEnum::LeadSource, 'Referral')->getId()->toString()], ['source_id' => "Choose one of your team's lead sources."]],
    'an owner outside the team' => [fn (): array => ['first_name' => 'Ada', 'owner_id' => UserEloquentModel::factory()->create()->id], ['owner_id' => 'Choose someone in your team.']],
    'a lost status with no reason' => [fn (string $teamId): array => ['first_name' => 'Ada', 'status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'Junk')->getId()->toString()], ['lost_reason_id' => 'Choose why the lead was lost.']],
    'the reason Other with no notes' => [fn (string $teamId): array => [
        'first_name' => 'Ada',
        'status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'Unqualified')->getId()->toString(),
        'lost_reason_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LostReason, 'Other')->getId()->toString(),
        'lost_notes' => '  ',
    ], ['lost_notes' => 'Say why the lead was lost.']],
]);

it('forbids someone an access rule stops from adding leads', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['create']]);

    actingAs($member)
        ->post(route('leads.store'), ['first_name' => 'Ada'])
        ->assertForbidden();

    expect(LeadEloquentModel::query()->count())->toBe(0);
});

it('requires authentication', function (): void {
    post(route('leads.store'), ['first_name' => 'Ada'])->assertRedirect(route('login'));

    expect(LeadEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
