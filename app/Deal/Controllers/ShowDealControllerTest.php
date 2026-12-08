<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Attachment\AttachmentEloquentModel;
use App\Comment\CommentEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Note\NoteEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('shows a deal with its comments, files and what has happened to it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Northwind']);
    actingAs($user)->post(route('deals.store'), ['name' => 'Northwind website', 'customer_id' => $customer->id, 'amount_in_cents' => 400_000]);
    $deal = DealEloquentModel::query()->sole();
    CommentEloquentModel::factory()->create(['team_id' => $teamId, 'ticket_id' => null, 'deal_id' => $deal->id, 'user_id' => $user->id, 'body' => 'Called, no answer']);
    AttachmentEloquentModel::factory()->on($deal)->create(['name' => 'brief.pdf']);
    CommentEloquentModel::factory()->create(['body' => "Another ticket's comment"]);

    actingAs($user)
        ->get(route('deals.show', $deal->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('deals/show')
            ->where('deal.id', $deal->id)
            ->where('deal.name', 'Northwind website')
            ->where('deal.customer_name', 'Northwind')
            ->where('deal.weighted_amount_in_cents', 40_000)
            ->has('comments', 1)
            ->where('comments.0.body', 'Called, no answer')
            ->has('attachments', 1)
            ->where('attachments.0.name', 'brief.pdf')
            ->has('activity', 1)
            ->where('activity.0.type', 'deal_created')
            ->where('can.update', true)
            ->has('members', 1)
            ->where('customers.0.id', $customer->id),
        );
});

it('says whether the viewer may change the deal', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['update', 'delete']]);

    actingAs($member)
        ->get(route('deals.show', $deal->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.update', false)
            ->where('can.delete', false),
        );
});

it('links a deal to the lead it was converted from', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->converted()->create(['team_id' => $user->current_team_id, 'first_name' => 'Ada', 'last_name' => 'Byrne']);
    $converted = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'lead_id' => $lead->id]);
    $added = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->get(route('deals.show', $converted->id))
        ->assertInertia(fn (Assert $page) => $page->where('lead', ['id' => $lead->id, 'name' => 'Ada Byrne']));

    actingAs($user)->get(route('deals.show', $added->id))
        ->assertInertia(fn (Assert $page) => $page->where('lead', null));
});

it('lists the deal\'s tasks, open ones first and soonest due first, with the task statuses and priorities', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    TaskEloquentModel::factory()->forDeal($deal)->done()->create(['title' => 'Done']);
    TaskEloquentModel::factory()->forDeal($deal)->create(['title' => 'Someday']);
    TaskEloquentModel::factory()->forDeal($deal)->create(['title' => 'Later', 'due_on' => '2027-03-01']);
    TaskEloquentModel::factory()->forDeal($deal)->create(['title' => 'Soon', 'due_on' => '2027-01-01']);
    TaskEloquentModel::factory()->forDeal(DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]))->create(['title' => 'Elsewhere']);

    actingAs($user)
        ->get(route('deals.show', $deal->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks', fn ($tasks): bool => collect($tasks)->pluck('title')->all() === ['Soon', 'Later', 'Someday', 'Done'])
            ->where('tasks.0.status', 'todo')
            ->where('tasks.0.due_on', '2027-01-01')
            ->where('taskStatuses', fn ($statuses): bool => collect($statuses)->pluck('value')->all() === ['backlog', 'todo', 'in_progress', 'done', 'canceled'])
            ->where('taskPriorities', fn ($priorities): bool => collect($priorities)->pluck('value')->all() === ['low', 'medium', 'high']),
        );
});

it('lists the deal\'s notes, newest first, with who wrote them', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    NoteEloquentModel::factory()->forDeal($deal)->create(['title' => 'First', 'user_id' => $user->id, 'created_at' => now()->subDay()]);
    NoteEloquentModel::factory()->forDeal($deal)->create(['title' => 'Latest', 'body' => '<p>Signed</p>', 'user_id' => $user->id]);
    NoteEloquentModel::factory()->forDeal(DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]))->create(['title' => 'Elsewhere']);

    actingAs($user)
        ->get(route('deals.show', $deal->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notes', fn ($notes): bool => collect($notes)->pluck('title')->all() === ['Latest', 'First'])
            ->where('notes.0.body', '<p>Signed</p>')
            ->where('notes.0.user_id', $user->id),
        );
});

it("returns not found for another team's deal", function (): void {
    $other = DealEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('deals.show', $other->id))
        ->assertNotFound();
});

it('requires authentication', function (): void {
    $deal = DealEloquentModel::factory()->create();

    get(route('deals.show', $deal->id))->assertRedirect(route('login'));
});
