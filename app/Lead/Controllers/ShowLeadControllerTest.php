<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Attachment\AttachmentEloquentModel;
use App\Comment\CommentEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\EmailScore\EmailScoreEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Note\NoteEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('shows a lead with its comments, files and what has happened to it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    actingAs($user)->post(route('leads.store'), ['first_name' => 'Ada', 'last_name' => 'Byrne', 'organization' => 'Northwind']);
    $lead = LeadEloquentModel::query()->sole();
    CommentEloquentModel::factory()->create(['team_id' => $teamId, 'ticket_id' => null, 'lead_id' => $lead->id, 'user_id' => $user->id, 'body' => 'Called, no answer']);
    AttachmentEloquentModel::factory()->on($lead)->create(['name' => 'brief.pdf']);
    CommentEloquentModel::factory()->create(['body' => "Another ticket's comment"]);

    actingAs($user)
        ->get(route('leads.show', $lead->id))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('leads/show')
            ->where('lead.id', $lead->id)
            ->where('lead.name', 'Ada Byrne')
            ->where('lead.organization', 'Northwind')
            ->has('comments', 1)
            ->where('comments.0.body', 'Called, no answer')
            ->has('attachments', 1)
            ->where('attachments.0.name', 'brief.pdf')
            ->has('activity', 1)
            ->where('activity.0.type', 'lead_created')
            ->where('can.update', true)
            ->has('members', 1),
        );
});

it('says whether the viewer may change the lead', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['update', 'delete']]);

    actingAs($member)
        ->get(route('leads.show', $lead->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('can.update', false)
            ->where('can.delete', false),
        );
});

it('suggests the company with the lead\'s organisation name and the contact with its email address to convert it with', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $user->current_team_id;
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Northwind']);
    $contact = ContactEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $customer->id, 'first_name' => 'Ada', 'last_name' => 'Byrne', 'email' => 'ada@northwind.test']);
    CustomerEloquentModel::factory()->create(['name' => 'Northwind']);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'organization' => 'NORTHWIND ', 'email' => 'Ada@Northwind.test']);
    $unmatched = LeadEloquentModel::factory()->create(['team_id' => $teamId, 'organization' => 'Northwind Traders', 'email' => 'someone@else.test']);

    actingAs($user)
        ->get(route('leads.show', $lead->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversion', ['deal' => null, 'customer' => ['id' => $customer->id, 'name' => 'Northwind'], 'contact' => ['id' => $contact->id, 'name' => 'Ada Byrne']])
            ->where('lead.converted_at', null)
            ->where('dealCan.create', true)
            ->where('customerCan.create', true)
            ->where('contactCan.create', true),
        );

    actingAs($user)
        ->get(route('leads.show', $unmatched->id))
        ->assertInertia(fn (Assert $page) => $page->where('conversion', ['deal' => null, 'customer' => null, 'contact' => null]));
});

it('links a converted lead to the deal it became', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->converted()->create(['team_id' => $user->current_team_id]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'lead_id' => $lead->id, 'name' => 'Website']);

    actingAs($user)
        ->get(route('leads.show', $lead->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('conversion.deal', ['id' => $deal->id, 'name' => 'Website'])
            ->whereNot('lead.converted_at', null),
        );
});

it('lists the lead\'s tasks, open ones first and soonest due first, with the task statuses and priorities', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    TaskEloquentModel::factory()->forLead($lead)->done()->create(['title' => 'Done']);
    TaskEloquentModel::factory()->forLead($lead)->create(['title' => 'Someday']);
    TaskEloquentModel::factory()->forLead($lead)->create(['title' => 'Later', 'due_on' => '2027-03-01']);
    TaskEloquentModel::factory()->forLead($lead)->create(['title' => 'Soon', 'due_on' => '2027-01-01']);
    TaskEloquentModel::factory()->forLead(LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]))->create(['title' => 'Elsewhere']);

    actingAs($user)
        ->get(route('leads.show', $lead->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('tasks', fn ($tasks): bool => collect($tasks)->pluck('title')->all() === ['Soon', 'Later', 'Someday', 'Done'])
            ->where('tasks.0.status', 'todo')
            ->where('tasks.0.due_on', '2027-01-01')
            ->where('taskStatuses', fn ($statuses): bool => collect($statuses)->pluck('value')->all() === ['backlog', 'todo', 'in_progress', 'done', 'canceled'])
            ->where('taskPriorities', fn ($priorities): bool => collect($priorities)->pluck('value')->all() === ['low', 'medium', 'high']),
        );
});

it('lists the lead\'s notes, newest first, with who wrote them', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    NoteEloquentModel::factory()->forLead($lead)->create(['title' => 'First', 'user_id' => $user->id, 'created_at' => now()->subDay()]);
    NoteEloquentModel::factory()->forLead($lead)->create(['title' => 'Latest', 'body' => '<p>Signed</p>', 'user_id' => $user->id]);
    NoteEloquentModel::factory()->forLead(LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]))->create(['title' => 'Elsewhere']);

    actingAs($user)
        ->get(route('leads.show', $lead->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('notes', fn ($notes): bool => collect($notes)->pluck('title')->all() === ['Latest', 'First'])
            ->where('notes.0.body', '<p>Signed</p>')
            ->where('notes.0.user_id', $user->id),
        );
});

it('says what the lead said about marketing emails, by their address', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'Ada@Example.com']);
    $unasked = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'new@example.com']);
    EmailPreferenceEloquentModel::factory()->unsubscribed(EmailPreferenceSourceEnum::Staff)->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com']);

    actingAs($user)
        ->get(route('leads.show', $lead->id))
        ->assertInertia(fn (Assert $page) => $page
            ->where('emailPreference.status', 'unsubscribed')
            ->where('emailPreference.source', 'staff')
            ->where('emailPreference.locked', false)
            ->has('emailPreference.changed_at'),
        );

    actingAs($user)
        ->get(route('leads.show', $unasked->id))
        ->assertInertia(fn (Assert $page) => $page->where('emailPreference', ['status' => null, 'source' => null, 'changed_at' => null, 'locked' => false]));
});

it("returns not found for another team's lead", function (): void {
    $other = LeadEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('leads.show', $other->id))
        ->assertNotFound();
});

it('requires authentication', function (): void {
    $lead = LeadEloquentModel::factory()->create();

    get(route('leads.show', $lead->id))->assertRedirect(route('login'));
});

it("shows the email score of the lead's address", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'Ada@Example.com']);
    $unknown = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => null]);
    EmailScoreEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'email' => 'ada@example.com', 'score' => 7]);

    actingAs($user)->get(route('leads.show', $lead->id))->assertInertia(fn (Assert $page) => $page->where('emailScore', 7));
    actingAs($user)->get(route('leads.show', $unknown->id))->assertInertia(fn (Assert $page) => $page->where('emailScore', 0));
});
