<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Deal\DealEloquentModel;
use App\Lead\LeadEloquentModel;
use App\Note\NoteEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\patch;

it("changes a note's title and body, keeping who wrote it and what it is about", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $writer = UserEloquentModel::factory()->inTeam($user->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $note = NoteEloquentModel::factory()->forDeal($deal)->create(['user_id' => $writer->id]);

    actingAs($user)
        ->patch(route('notes.patch', $note->id), ['title' => '', 'body' => '<p>Moved to <em>March</em><iframe src="x"></iframe></p>'])
        ->assertSessionHasNoErrors();

    expect($note->fresh()->only(['title', 'body', 'user_id', 'subject_id']))->toEqual([
        'title' => null,
        'body' => '<p>Moved to <em>March</em></p>',
        'user_id' => $writer->id,
        'subject_id' => $deal->id,
    ]);
});

it('refuses a note with nothing in it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $note = NoteEloquentModel::factory()->forLead($lead)->create(['body' => '<p>Kept</p>']);

    actingAs($user)
        ->patch(route('notes.patch', $note->id), ['body' => '<p></p>'])
        ->assertSessionHasErrors(['body' => 'Write the note.']);

    expect($note->fresh()->body)->toBe('<p>Kept</p>');
});

it('needs the right to change the lead or deal the note is about', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $lead = LeadEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $note = NoteEloquentModel::factory()->forLead($lead)->create(['body' => '<p>Kept</p>']);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['lead'], 'actions' => ['update']]);

    actingAs($member)->patch(route('notes.patch', $note->id), ['body' => '<p>Mine now</p>'])->assertForbidden();

    expect($note->fresh()->body)->toBe('<p>Kept</p>');
});

it("returns not found for another team's note", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $note = NoteEloquentModel::factory()->create(['body' => '<p>Kept</p>']);

    actingAs($user)->patch(route('notes.patch', $note->id), ['body' => '<p>Mine now</p>'])->assertNotFound();

    expect($note->fresh()->body)->toBe('<p>Kept</p>');
});

it('asks a guest to log in', function (): void {
    $note = NoteEloquentModel::factory()->create();

    patch(route('notes.patch', $note->id), ['body' => '<p>Hi</p>'])->assertRedirect(route('login'));
});
