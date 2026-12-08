<?php

declare(strict_types=1);

use App\Article\ArticleClassificationEnum;
use App\Article\ArticleEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\CustomObject\CustomObjectEloquentModel;
use App\Deal\DealEloquentModel;
use App\Invoice\InvoiceEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Project\ProjectEloquentModel;
use App\Record\RecordEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\getJson;

it('returns the most recent tickets when there is no search term', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Harbour Dental']);
    TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'number' => 1, 'title' => 'Older']);
    TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'number' => 2, 'title' => 'Newer']);

    actingAs($user)
        ->getJson(route('search'))
        ->assertOk()
        ->assertJsonCount(2, 'recentTickets')
        ->assertJsonPath('recentTickets.0.title', 'Newer')
        ->assertJsonPath('recentTickets.0.subtitle', 'Harbour Dental')
        ->assertJsonMissingPath('customers');
});

it('finds tickets, projects, customers, contacts and invoices matching the term', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $user = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Harbour Dental']);
    TicketEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'title' => 'Harbour printer jammed']);
    ContactEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'first_name' => 'Harbour', 'last_name' => 'Admin']);
    $project = ProjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'name' => 'Harbour refit']);
    ProjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Harbour secret', 'visibility' => 'restricted']);

    actingAs($user)
        ->getJson(route('search', ['q' => 'harbour']))
        ->assertOk()
        ->assertJsonPath('tickets.0.title', 'Harbour printer jammed')
        ->assertJsonPath('customers.0.title', 'Harbour Dental')
        ->assertJsonPath('customers.0.url', route('customers.show', $customer->id))
        ->assertJsonPath('contacts.0.title', 'Harbour Admin')
        ->assertJsonCount(1, 'projects')
        ->assertJsonPath('projects.0.url', route('projects.show', $project->id))
        ->assertJsonCount(0, 'invoices');
});

it("finds deals by their name or their company's, with the company beneath", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name' => 'Harbour Dental']);
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'name' => 'New surgery fit-out']);
    DealEloquentModel::factory()->create(['name' => 'Harbour for another team']);

    actingAs($user)
        ->getJson(route('search', ['q' => 'harbour']))
        ->assertJsonCount(1, 'deals')
        ->assertJsonPath('deals.0.title', 'New surgery fit-out')
        ->assertJsonPath('deals.0.subtitle', 'Harbour Dental')
        ->assertJsonPath('deals.0.url', route('deals.show', $deal->id));
});

it('finds leads, converted ones too', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'organization' => 'Northwind', 'created_at' => now()->subDay()]);
    LeadEloquentModel::factory()->converted()->create(['team_id' => $user->current_team_id, 'organization' => 'Northwind Traders']);

    actingAs($user)
        ->getJson(route('search', ['q' => 'northwind']))
        ->assertJsonCount(2, 'leads');
});

it('finds an invoice by its number', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $customer = CustomerEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $invoice = InvoiceEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'customer_id' => $customer->id, 'number' => 142]);

    actingAs($user)
        ->getJson(route('search', ['q' => '#142']))
        ->assertJsonPath('invoices.0.title', 'Invoice #142')
        ->assertJsonPath('invoices.0.url', route('invoices.show', $invoice->id));
});

it('never returns another team\'s records', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    CustomerEloquentModel::factory()->create(['name' => 'Harbour Dental']);
    TicketEloquentModel::factory()->create(['title' => 'Harbour printer jammed']);

    actingAs($user)
        ->getJson(route('search', ['q' => 'harbour']))
        ->assertJsonCount(0, 'customers')
        ->assertJsonCount(0, 'tickets');
});

it('requires a signed-in user', function (): void {
    getJson(route('search'))->assertUnauthorized();
});

it("finds records of the team's live custom objects, under their object's name", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $vehicles = CustomObjectEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'name_plural' => 'Vehicles']);
    $van = RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Harbour van']);
    RecordEloquentModel::factory()->of($vehicles)->create(['name' => 'Bike']);
    RecordEloquentModel::factory()->of(CustomObjectEloquentModel::factory()->archived()->create(['team_id' => $user->current_team_id]))->create(['name' => 'Harbour archive']);
    RecordEloquentModel::factory()->create(['name' => 'Harbour elsewhere']);

    actingAs($user)
        ->getJson(route('search', ['q' => 'harbour']))
        ->assertJsonCount(1, 'records')
        ->assertJsonPath('records.0', [
            'id' => $van->id,
            'title' => 'Harbour van',
            'subtitle' => 'Vehicles',
            'url' => route('records.show', [$vehicles->id, $van->id]),
        ]);
});

it('finds articles the person may read by their body, leaving out archived ones', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Member)->create();
    $team = ['team_id' => $owner->current_team_id];
    $reset = ArticleEloquentModel::factory()->create([...$team, 'title' => 'Reset a router', 'summary' => 'Factory reset steps', 'body_text' => 'Hold the harbour button']);
    ArticleEloquentModel::factory()->classified(ArticleClassificationEnum::Confidential)->create([...$team, 'title' => 'Harbour admin password']);
    ArticleEloquentModel::factory()->archived()->create([...$team, 'title' => 'Old harbour notes']);

    actingAs($member)
        ->getJson(route('search', ['q' => 'harbour']))
        ->assertJsonCount(1, 'articles')
        ->assertJsonPath('articles.0', [
            'id' => $reset->id,
            'title' => 'Reset a router',
            'subtitle' => 'Factory reset steps',
            'url' => route('articles.show', $reset->id),
        ]);

    actingAs($owner)
        ->getJson(route('search', ['q' => 'harbour']))
        ->assertJsonCount(2, 'articles');
});
