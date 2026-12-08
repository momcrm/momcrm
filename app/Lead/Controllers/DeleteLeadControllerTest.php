<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Attachment\AttachmentEloquentModel;
use App\Comment\CommentEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Note\NoteEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\delete;

it('deletes a lead with its comments, files, tasks and notes, and goes back to the list', function (): void {
    Storage::fake('local');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $attachment = AttachmentEloquentModel::factory()->on($lead)->create();
    Storage::disk('local')->put($attachment->path, 'pdf');
    $comment = CommentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'ticket_id' => null, 'lead_id' => $lead->id]);
    $task = TaskEloquentModel::factory()->forLead($lead)->create();
    $note = NoteEloquentModel::factory()->forLead($lead)->create();

    actingAs($user)
        ->delete(route('leads.destroy', $lead->id))
        ->assertRedirectToRoute('leads.index');

    assertModelMissing($lead);
    assertModelMissing($attachment);
    assertModelMissing($comment);
    assertModelMissing($task);
    assertModelMissing($note);
    Storage::disk('local')->assertMissing($attachment->path);
});

it("returns not found for another team's lead", function (): void {
    $other = LeadEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->delete(route('leads.destroy', $other->id))
        ->assertNotFound();

    assertModelExists($other);
});

it('forbids someone an access rule stops from deleting leads', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['delete']]);
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->delete(route('leads.destroy', $lead->id))
        ->assertForbidden();

    assertModelExists($lead);
});

it('requires authentication', function (): void {
    $lead = LeadEloquentModel::factory()->create();

    delete(route('leads.destroy', $lead->id))->assertRedirect(route('login'));

    assertModelExists($lead);
});
