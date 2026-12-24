<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailScore\EmailScoreEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it("lists the current team's leads, newest first", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Old', 'created_at' => now()->subDay()]);
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Ada', 'last_name' => 'Byrne']);
    LeadEloquentModel::factory()->create(['first_name' => 'Another team']);

    actingAs($user)
        ->get(route('leads.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/index')
            ->where('leads.total', 2)
            ->where('leads.data.0.name', 'Ada Byrne')
            ->where('leads.data.1.first_name', 'Old')
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'desc'),
        );
});

it('searches leads by name, email or organisation', function (string $search, string $found): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Ada', 'last_name' => 'Byrne', 'email' => 'ada@one.test', 'organization' => 'Northwind']);
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Kim', 'last_name' => 'Lowe', 'email' => 'kim@two.test', 'organization' => 'Contoso']);

    actingAs($user)
        ->get(route('leads.index', ['search' => $search]))
        ->assertInertia(fn (Assert $page) => $page->where('leads.total', 1)->where('leads.data.0.first_name', $found));
})->with([
    'first name' => ['kim', 'Kim'],
    'last name' => ['byrne', 'Ada'],
    'email' => ['two.test', 'Kim'],
    'organisation' => ['northwind', 'Ada'],
]);

it('filters leads by status, source, owner and a custom field', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $contacted = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'Contacted')->getId()->toString();
    $referral = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadSource, 'Referral')->getId()->toString();
    $hot = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $teamId]);
    $match = ['team_id' => $teamId, 'status_id' => $contacted, 'source_id' => $referral, 'owner_id' => $user->id, 'custom_fields' => [$hot->id => true]];
    LeadEloquentModel::factory()->create([...$match, 'first_name' => 'Match']);
    LeadEloquentModel::factory()->create([...$match, 'first_name' => 'New', 'status_id' => FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'New')->getId()->toString()]);
    LeadEloquentModel::factory()->create([...$match, 'first_name' => 'No source', 'source_id' => null]);
    LeadEloquentModel::factory()->create([...$match, 'first_name' => 'Nobody', 'owner_id' => null]);
    LeadEloquentModel::factory()->create([...$match, 'first_name' => 'Unticked', 'custom_fields' => []]);

    actingAs($user)
        ->get(route('leads.index', ['status' => $contacted, 'source' => $referral, 'owner' => $user->id, 'cf' => [$hot->id => '1']]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.status', $contacted)
            ->where('filters.source', $referral)
            ->where('filters.owner', $user->id)
            ->where('filters.custom_fields', [$hot->id => '1'])
            ->where('leads.total', 1)
            ->where('leads.data.0.first_name', 'Match'),
        );

    actingAs($user)
        ->get(route('leads.index', ['owner' => 'none', 'status' => 'not-a-uuid']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.owner', 'none')
            ->where('filters.status', null)
            ->where('leads.total', 1)
            ->where('leads.data.0.first_name', 'Nobody'),
        );
});

it("sorts leads by a column, a status's place in the list or a custom field, and newest first when the sort is unknown", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $score = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->ofType(CustomFieldTypeEnum::Number)->create(['team_id' => $teamId]);
    LeadEloquentModel::factory()->inStatus('Nurture')->create(['team_id' => $teamId, 'first_name' => 'Ann', 'organization' => 'Zeta', 'annual_revenue_in_cents' => 100, 'custom_fields' => [$score->id => 40], 'created_at' => now()->subDay()]);
    LeadEloquentModel::factory()->inStatus('Contacted')->create(['team_id' => $teamId, 'first_name' => 'Bob', 'organization' => 'Acme', 'annual_revenue_in_cents' => 900, 'custom_fields' => [$score->id => 5]]);

    $names = fn (array $query): array => array_column(
        actingAs($user)->get(route('leads.index', $query))->viewData('page')['props']['leads']['data'],
        'first_name',
    );

    expect($names(['sort' => 'name', 'direction' => 'asc']))->toBe(['Ann', 'Bob'])
        ->and($names(['sort' => 'name']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'organization', 'direction' => 'asc']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'annual_revenue']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'status', 'direction' => 'asc']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => "cf:{$score->id}", 'direction' => 'asc']))->toBe(['Bob', 'Ann'])
        ->and($names(['sort' => 'team_id', 'direction' => 'asc']))->toBe(['Ann', 'Bob']);

    actingAs($user)
        ->get(route('leads.index', ['sort' => 'team_id', 'direction' => 'sideways']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.sort', 'created_at')
            ->where('filters.direction', 'desc'),
        );
});

it('lists leads in board order for the board, keeping the filters and the table sort', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Second', 'position' => 1]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'First', 'position' => 0, 'created_at' => now()->subDay()]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Owned', 'owner_id' => $user->id, 'position' => 2]);

    actingAs($user)
        ->get(route('leads.index', ['view' => 'board', 'owner' => 'none', 'sort' => 'email', 'direction' => 'asc']))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.view', 'board')
            ->where('filters.sort', 'email')
            ->where('filters.direction', 'asc')
            ->where('leads.total', 2)
            ->where('leads.data.0.first_name', 'First')
            ->where('leads.data.1.first_name', 'Second'),
        );

    actingAs($user)
        ->get(route('leads.index', ['view' => 'gallery']))
        ->assertInertia(fn (Assert $page) => $page->where('filters.view', 'table'));
});

it('leaves converted leads out unless asked for them', function (?string $converted, array $names): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'first_name' => 'Open', 'last_name' => null, 'created_at' => now()->subDay()]);
    LeadEloquentModel::factory()->converted()->create(['team_id' => $user->current_team_id, 'first_name' => 'Converted', 'last_name' => null]);

    actingAs($user)
        ->get(route('leads.index', ['converted' => $converted]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.converted', in_array($converted, ['only', 'all'], true) ? $converted : null)
            ->where('leads.data', fn ($leads): bool => collect($leads)->pluck('name')->all() === $names),
        );
})->with([
    'by default' => [null, ['Open']],
    'converted only' => ['only', ['Converted']],
    'converted too' => ['all', ['Converted', 'Open']],
    'nonsense' => ['sometimes', ['Open']],
]);

it('counts each lead\'s open tasks', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $busy = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'created_at' => now()->subDay()]);
    $idle = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    TaskEloquentModel::factory()->forLead($busy)->count(2)->create();
    TaskEloquentModel::factory()->forLead($busy)->done()->create();

    actingAs($user)
        ->get(route('leads.index', ['view' => 'board']))
        ->assertInertia(fn (Assert $page) => $page->where('leads.data', fn ($rows): bool => collect($rows)->pluck('open_tasks_count', 'id')->sortKeys()->all() === collect([$busy->id => 2, $idle->id => 0])->sortKeys()->all()));
});

it('says for each lead whether the viewer may change it', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->get(route('leads.index'))
        ->assertInertia(fn (Assert $page) => $page->where('leads.data.0.can.update', true));

    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['update']]);

    actingAs($member)->get(route('leads.index'))
        ->assertInertia(fn (Assert $page) => $page->where('leads.data.0.can.update', false));
});

it('requires authentication', function (): void {
    get(route('leads.index'))->assertRedirect(route('login'));
});

it('says what each lead said about marketing emails, and filters by it', function (?string $filter, array $found): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Subscribed', 'email' => 'Sub@Example.com', 'created_at' => now()->subMinutes(1)]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Unsubscribed', 'email' => 'out@example.com', 'created_at' => now()->subMinutes(2)]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Unasked', 'email' => 'link@example.com', 'created_at' => now()->subMinutes(3)]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Unknown', 'email' => null, 'created_at' => now()->subMinutes(4)]);
    EmailPreferenceEloquentModel::factory()->subscribed()->create(['team_id' => $teamId, 'email' => 'sub@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $teamId, 'email' => 'out@example.com']);
    EmailPreferenceEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'link@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['email' => 'sub@example.com']);

    actingAs($user)
        ->get(route('leads.index', ['marketing' => $filter]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.marketing', in_array($filter, ['subscribed', 'unsubscribed', 'none'], true) ? $filter : null)
            ->where('leads.data', fn ($leads): bool => collect($leads)->pluck('marketing_status', 'first_name')->all() === $found),
        );
})->with([
    'no filter' => [null, ['Subscribed' => 'subscribed', 'Unsubscribed' => 'unsubscribed', 'Unasked' => null, 'Unknown' => null]],
    'subscribed' => ['subscribed', ['Subscribed' => 'subscribed']],
    'unsubscribed' => ['unsubscribed', ['Unsubscribed' => 'unsubscribed']],
    'nothing said' => ['none', ['Unasked' => null, 'Unknown' => null]],
    'a filter that makes no sense' => ['paused', ['Subscribed' => 'subscribed', 'Unsubscribed' => 'unsubscribed', 'Unasked' => null, 'Unknown' => null]],
]);

it("shows each lead's email score, and filters by it", function (?string $filter, array $found): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Hot', 'email' => 'Hot@Example.com', 'created_at' => now()->subMinutes(1)]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Warm', 'email' => 'warm@example.com', 'created_at' => now()->subMinutes(2)]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Cold', 'email' => 'cold@example.com', 'created_at' => now()->subMinutes(3)]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'first_name' => 'Unknown', 'email' => null, 'created_at' => now()->subMinutes(4)]);
    EmailScoreEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'hot@example.com', 'score' => 12]);
    EmailScoreEloquentModel::factory()->create(['team_id' => $teamId, 'email' => 'warm@example.com', 'score' => 5]);
    // Another team's score for the same address is not this team's.
    EmailScoreEloquentModel::factory()->create(['email' => 'cold@example.com', 'score' => 40]);

    actingAs($user)
        ->get(route('leads.index', ['score' => $filter]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.score', in_array($filter, ['5', '10', 'none'], true) ? $filter : null)
            ->where('leads.data', fn ($leads): bool => collect($leads)->pluck('email_score', 'first_name')->all() === $found),
        );
})->with([
    'no filter' => [null, ['Hot' => 12, 'Warm' => 5, 'Cold' => 0, 'Unknown' => 0]],
    'at least five' => ['5', ['Hot' => 12, 'Warm' => 5]],
    'at least ten' => ['10', ['Hot' => 12]],
    'no score' => ['none', ['Cold' => 0, 'Unknown' => 0]],
    'a filter that makes no sense' => ['hot', ['Hot' => 12, 'Warm' => 5, 'Cold' => 0, 'Unknown' => 0]],
]);
