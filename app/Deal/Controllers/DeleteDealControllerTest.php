<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Attachment\AttachmentEloquentModel;
use App\Comment\CommentEloquentModel;
use App\Deal\DealEloquentModel;
use App\Note\NoteEloquentModel;
use App\Task\TaskEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertModelExists;
use function Pest\Laravel\assertModelMissing;
use function Pest\Laravel\delete;

it('deletes a deal with its comments, files, tasks and notes, and goes back to the list', function (): void {
    Storage::fake('local');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $attachment = AttachmentEloquentModel::factory()->on($deal)->create();
    Storage::disk('local')->put($attachment->path, 'pdf');
    $comment = CommentEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'ticket_id' => null, 'deal_id' => $deal->id]);
    $task = TaskEloquentModel::factory()->forDeal($deal)->create();
    $note = NoteEloquentModel::factory()->forDeal($deal)->create();

    actingAs($user)
        ->delete(route('deals.destroy', $deal->id))
        ->assertRedirectToRoute('deals.index');

    assertModelMissing($deal);
    assertModelMissing($attachment);
    assertModelMissing($comment);
    assertModelMissing($task);
    assertModelMissing($note);
    Storage::disk('local')->assertMissing($attachment->path);
});

it("returns not found for another team's deal", function (): void {
    $other = DealEloquentModel::factory()->create();

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->delete(route('deals.destroy', $other->id))
        ->assertNotFound();

    assertModelExists($other);
});

it('forbids someone an access rule stops from deleting deals', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['delete']]);
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)
        ->delete(route('deals.destroy', $deal->id))
        ->assertForbidden();

    assertModelExists($deal);
});

it('requires authentication', function (): void {
    $deal = DealEloquentModel::factory()->create();

    delete(route('deals.destroy', $deal->id))->assertRedirect(route('login'));

    assertModelExists($deal);
});
