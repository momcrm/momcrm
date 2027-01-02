<?php

declare(strict_types=1);

use App\Comment\CommentEloquentModel;
use App\Customer\CustomerEloquentModel;
use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetDealTool;
use App\Note\NoteEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;

it('gives the deal with its company, tasks, notes and comments, and the lead it came from', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $company = CustomerEloquentModel::factory()->create(['team_id' => $teamId, 'name' => 'Harbour Dental']);
    $lead = LeadEloquentModel::factory()->converted()->create(['team_id' => $teamId]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'customer_id' => $company->id, 'lead_id' => $lead->id, 'amount_in_cents' => 100000, 'probability' => 50]);
    TaskEloquentModel::factory()->forDeal($deal)->create(['title' => 'Send the quote']);
    NoteEloquentModel::factory()->forDeal($deal)->create(['title' => 'Budget']);
    CommentEloquentModel::factory()->create(['team_id' => $teamId, 'ticket_id' => null, 'deal_id' => $deal->id, 'body' => 'Waiting on the board']);

    MomCrmServer::actingAs($user)->tool(GetDealTool::class, ['id' => $deal->id])
        ->assertOk()
        ->assertStructuredContentPaths([
            'company' => ['id' => $company->id, 'name' => 'Harbour Dental'],
            'amount_in_cents' => 100000,
            'weighted_amount_in_cents' => 50000,
            'lead.id' => $lead->id,
            'tasks.0.title' => 'Send the quote',
            'notes.0.title' => 'Budget',
            'comments.0.body' => 'Waiting on the board',
        ]);
});
