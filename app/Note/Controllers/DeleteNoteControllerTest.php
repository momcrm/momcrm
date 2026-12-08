<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Deal\DealEloquentModel;
use App\Note\NoteEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\delete;

it('deletes a note', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $note = NoteEloquentModel::factory()->forDeal($deal)->create();
    $kept = NoteEloquentModel::factory()->forDeal($deal)->create();

    actingAs($user)->delete(route('notes.destroy', $note->id))->assertRedirect();

    expect(NoteEloquentModel::query()->pluck('id')->all())->toBe([$kept->id]);
});

it('needs the right to change the deal the note is about', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    $note = NoteEloquentModel::factory()->forDeal($deal)->create();
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['update']]);

    actingAs($member)->delete(route('notes.destroy', $note->id))->assertForbidden();

    expect($note->fresh())->not->toBeNull();
});

it("returns not found for another team's note", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $note = NoteEloquentModel::factory()->create();

    actingAs($user)->delete(route('notes.destroy', $note->id))->assertNotFound();

    expect($note->fresh())->not->toBeNull();
});

it('asks a guest to log in', function (): void {
    $note = NoteEloquentModel::factory()->create();

    delete(route('notes.destroy', $note->id))->assertRedirect(route('login'));
});
