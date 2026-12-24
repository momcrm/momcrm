<?php

declare(strict_types=1);

use App\Lead\LeadEloquentModel;
use App\Segment\SegmentEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('opens the list the segment is of with its filters on, saying which segment it is', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Nobody owns', 'filters' => ['owner' => 'none', 'search' => 'acme']]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'organization' => 'Acme', 'owner_id' => null]);
    LeadEloquentModel::factory()->create(['team_id' => $teamId, 'organization' => 'Acme', 'owner_id' => $user->id]);

    actingAs($user)
        ->get(route('segments.show', $segment->id))
        ->assertRedirect(route('leads.index', ['owner' => 'none', 'search' => 'acme', 'segment' => $segment->id]));

    actingAs($user)
        ->get(route('leads.index', ['owner' => 'none', 'search' => 'acme', 'segment' => $segment->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('leads.total', 1)
            ->where('segment', ['id' => $segment->id, 'name' => 'Nobody owns', 'changed' => false]),
        );
});

it('opens a segment of contacts on the contacts list', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->ofContacts()->create(['team_id' => $user->current_team_id, 'name' => 'Portal users', 'filters' => ['portal' => '1']]);

    actingAs($user)
        ->get(route('segments.show', $segment->id))
        ->assertRedirect(route('contacts.index', ['portal' => '1', 'segment' => $segment->id]));

    actingAs($user)
        ->get(route('contacts.index', ['portal' => '1', 'segment' => $segment->id]))
        ->assertInertia(fn (Assert $page) => $page->where('segment', ['id' => $segment->id, 'name' => 'Portal users', 'changed' => false]));
});

it('says when the list no longer has the filters the segment was saved with', function (array $query, bool $changed): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $segment = SegmentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'filters' => ['owner' => 'none', 'search' => 'acme']]);

    actingAs($user)
        ->get(route('leads.index', [...$query, 'segment' => $segment->id]))
        ->assertInertia(fn (Assert $page) => $page->where('segment.changed', $changed));
})->with([
    'the same filters, sorted and shown another way' => [['search' => 'acme', 'owner' => 'none', 'sort' => 'email', 'view' => 'board', 'page' => '1'], false],
    'a filter dropped' => [['owner' => 'none'], true],
    'a filter added' => [['owner' => 'none', 'search' => 'acme', 'converted' => 'all'], true],
    'a filter changed' => [['owner' => 'none', 'search' => 'contoso'], true],
]);

it('tells a list about no segment when it is of the other list, of another team or not there', function (Closure $segmentId): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->get(route('leads.index', ['segment' => $segmentId($user)]))
        ->assertInertia(fn (Assert $page) => $page->where('segment', null));
})->with([
    'of contacts' => [fn (UserEloquentModel $user): string => SegmentEloquentModel::factory()->ofContacts()->create(['team_id' => $user->current_team_id])->id],
    'of another team' => [fn (): string => SegmentEloquentModel::factory()->create()->id],
    'not there' => [fn (): string => fake()->uuid()],
    'not an id' => [fn (): string => 'newsletter'],
]);

it("returns not found for another team's segment", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)->get(route('segments.show', SegmentEloquentModel::factory()->create()->id))->assertNotFound();
});

it('asks a guest to log in', function (): void {
    get(route('segments.show', SegmentEloquentModel::factory()->create()->id))->assertRedirect(route('login'));
});
