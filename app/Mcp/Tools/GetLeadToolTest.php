<?php

declare(strict_types=1);

use App\Comment\CommentEloquentModel;
use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Mcp\MomCrmServer;
use App\Mcp\Tools\GetLeadTool;
use App\Note\NoteEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;

it('gives the lead with its tasks, notes and comments, and the deal it became', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = (string) $user->current_team_id;
    $lead = LeadEloquentModel::factory()->converted()->create(['team_id' => $teamId, 'website' => 'https://harbour.test']);
    $deal = DealEloquentModel::factory()->create(['team_id' => $teamId, 'lead_id' => $lead->id, 'name' => 'New phones']);
    TaskEloquentModel::factory()->forLead($lead)->create(['title' => 'Call back', 'assignee_id' => $user->id]);
    NoteEloquentModel::factory()->forLead($lead)->create(['title' => 'Budget', 'user_id' => $user->id]);
    CommentEloquentModel::factory()->create(['team_id' => $teamId, 'ticket_id' => null, 'lead_id' => $lead->id, 'user_id' => $user->id, 'body' => 'Sounds keen']);

    MomCrmServer::actingAs($user)->tool(GetLeadTool::class, ['id' => $lead->id])
        ->assertOk()
        ->assertStructuredContentPaths([
            'website' => 'https://harbour.test',
            'deal' => ['id' => $deal->id, 'name' => 'New phones'],
            'tasks.0.title' => 'Call back',
            'tasks.0.assignee.name' => $user->name,
            'notes.0.title' => 'Budget',
            'notes.0.author.name' => $user->name,
            'comments.0.body' => 'Sounds keen',
        ]);
});
