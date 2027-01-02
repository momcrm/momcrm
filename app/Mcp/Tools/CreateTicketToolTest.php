<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Choice\ChoiceEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\CreateTicketTool;
use App\TeamUser\Actions\CreateTeamUser;
use App\Ticket\TicketEloquentModel;
use App\User\UserEloquentModel;

beforeEach(fn () => letAiAppMakeChanges());

it('opens the ticket as the person, with its labels and subtasks', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);
    $label = ChoiceEloquentModel::factory()->label()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($user)->tool(CreateTicketTool::class, [
        'title' => '  Printer jammed ',
        'description' => '',
        'company_id' => $company->id,
        'assignee_id' => 'me',
        'label_ids' => [$label->id],
        'subtasks' => [' Order a new tray '],
    ])
        ->assertOk()
        ->assertStructuredContentPaths([
            'title' => 'Printer jammed',
            'company' => ['id' => $company->id, 'name' => 'Harbour Dental'],
            'assignee' => ['id' => $user->id, 'name' => $user->name],
        ]);

    $ticket = TicketEloquentModel::query()->where('title', 'Printer jammed')->sole();

    expect($ticket->description)->toBeNull()
        ->and($ticket->team_id)->toBe($teamId)
        ->and($ticket->status_id)->not->toBeNull()
        ->and($ticket->labels->pluck('id')->all())->toBe([$label->id])
        ->and(TicketEloquentModel::query()->where('parent_id', $ticket->id)->sole()->title)->toBe('Order a new tray');
});

it('says what is missing or wrong, and opens nothing', function (Closure $arguments, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;

    MomCrmServer::actingAs($user)->tool(CreateTicketTool::class, $arguments())->assertHasErrors([$message]);

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
})->with([
    'no company or project' => [fn (): array => ['title' => 'Printer jammed'], 'Choose the company this ticket is for, or put it in a project.'],
    "another team's company" => [fn (): array => ['title' => 'Printer jammed', 'company_id' => CustomerEloquentModel::factory()->create()->id], 'Choose the company this ticket is for.'],
]);

it("keeps to the team's access rules", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $owner->current_team_id;
    $member = UserEloquentModel::factory()->create(['current_team_id' => $teamId]);
    CreateTeamUser::fromIds(teamId: $teamId, userId: $member->id);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $teamId, 'resources' => ['ticket'], 'actions' => ['create']]);
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId]);

    MomCrmServer::actingAs($member)->tool(CreateTicketTool::class, ['title' => 'Printer jammed', 'company_id' => $company->id])->assertHasErrors();

    expect(TicketEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});
