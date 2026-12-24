<?php

declare(strict_types=1);

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\CustomField\CustomFieldEloquentModel;
use App\CustomField\CustomFieldTargetEnum;
use App\CustomField\CustomFieldTypeEnum;
use App\Segment\SegmentEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('saves the filters the leads list has on as a segment, keeping only those the list acts on', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $contacted = FindChoice::byNameForTeam($teamId, ChoiceListEnum::LeadStatus, 'Contacted')->getId()->toString();
    $hot = CustomFieldEloquentModel::factory()->on(CustomFieldTargetEnum::Lead)->ofType(CustomFieldTypeEnum::Checkbox)->create(['team_id' => $teamId]);

    actingAs($user)
        ->from(route('leads.index'))
        ->post(route('segments.store'), [
            'name' => ' Hot and contacted ',
            'target' => 'lead',
            'filters' => [
                'search' => ' acme ',
                'status' => $contacted,
                'owner' => 'none',
                'source' => 'not-an-id',
                'marketing' => 'subscribed',
                'score' => '10',
                'cf' => [$hot->id => '1', 'unknown' => '1'],
                'view' => 'board',
                'sort' => 'email',
                'page' => '3',
            ],
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('leads.index'));

    expect(SegmentEloquentModel::query()->sole()->only(['team_id', 'name', 'target', 'filters', 'created_by']))->toEqual([
        'team_id' => $teamId,
        'name' => 'Hot and contacted',
        'target' => 'lead',
        'filters' => ['search' => 'acme', 'status' => $contacted, 'owner' => 'none', 'marketing' => 'subscribed', 'score' => '10', 'cf' => [$hot->id => '1']],
        'created_by' => $user->id,
    ]);
});

it('saves a segment of contacts, and one with no filters for everyone', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)->post(route('segments.store'), ['name' => 'Portal users', 'target' => 'contact', 'filters' => ['portal' => '1', 'primary' => '0', 'customer' => fake()->uuid()]])->assertSessionHasNoErrors();
    actingAs($user)->post(route('segments.store'), ['name' => 'Everyone', 'target' => 'contact', 'filters' => []])->assertSessionHasNoErrors();

    expect(SegmentEloquentModel::query()->orderBy('name')->get()->map->only(['name', 'target', 'filters'])->all())->toEqual([
        ['name' => 'Everyone', 'target' => 'contact', 'filters' => null],
        ['name' => 'Portal users', 'target' => 'contact', 'filters' => ['primary' => '0', 'portal' => '1']],
    ]);
});

it('checks what is saved', function (array $sent, string $field, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Taken']);
    SegmentEloquentModel::factory()->create(['name' => 'Another team']);

    actingAs($user)
        ->post(route('segments.store'), [...['name' => 'New', 'target' => 'lead', 'filters' => []], ...$sent])
        ->assertSessionHasErrors([$field => $message]);

    expect(SegmentEloquentModel::query()->withoutGlobalScopes()->count())->toBe(2);
})->with([
    'no name' => [['name' => '  '], 'name', 'The name field is required.'],
    'a name too long' => [['name' => str_repeat('a', 101)], 'name', 'The name field must not be greater than 100 characters.'],
    'a name in use' => [['name' => 'Taken'], 'name', 'There is already a segment with this name.'],
    'another list' => [['target' => 'deal'], 'target', 'The selected target is invalid.'],
    'filters that are not a list' => [['filters' => 'status'], 'filters', 'The filters could not be read.'],
]);

it("may reuse a name another team's segment has", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    SegmentEloquentModel::factory()->create(['name' => 'Newsletter']);

    actingAs($user)->post(route('segments.store'), ['name' => 'Newsletter', 'target' => 'lead', 'filters' => []])->assertSessionHasNoErrors();
});

it('asks a guest to log in', function (): void {
    post(route('segments.store'), ['name' => 'New', 'target' => 'lead', 'filters' => []])->assertRedirect(route('login'));
});
