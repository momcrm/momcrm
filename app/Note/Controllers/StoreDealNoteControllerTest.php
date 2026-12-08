<?php

declare(strict_types=1);

use App\AccessRule\AccessRuleEloquentModel;
use App\Deal\DealEloquentModel;
use App\Note\NoteEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

it('adds a note to a deal, keeping only what the editor makes', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->from(route('deals.show', $deal->id))
        ->post(route('deals.notes.store', $deal->id), ['title' => ' Call notes ', 'body' => '<p>Wants a <strong>demo</strong><script>alert(1)</script></p>'])
        ->assertRedirect(route('deals.show', $deal->id))
        ->assertSessionHasNoErrors();

    expect(NoteEloquentModel::query()->sole()->only(['team_id', 'subject_type', 'subject_id', 'title', 'body', 'user_id']))->toEqual([
        'team_id' => $user->current_team_id,
        'subject_type' => 'deal',
        'subject_id' => $deal->id,
        'title' => 'Call notes',
        'body' => '<p>Wants a <strong>demo</strong></p>',
        'user_id' => $user->id,
    ]);
});

it('keeps a note without a title as untitled', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)->post(route('deals.notes.store', $deal->id), ['title' => ' ', 'body' => '<p>Budget signed off</p>'])->assertSessionHasNoErrors();

    expect(NoteEloquentModel::query()->sole()->title)->toBeNull();
});

it("checks the note's fields", function (array $sent, string $field, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    actingAs($user)
        ->post(route('deals.notes.store', $deal->id), $sent)
        ->assertSessionHasErrors([$field => $message]);

    expect(NoteEloquentModel::query()->count())->toBe(0);
})->with([
    'no body' => [['title' => 'Call'], 'body', 'Write the note.'],
    'a body with nothing in it' => [['body' => '<p> </p><script>alert(1)</script>'], 'body', 'Write the note.'],
    'a title too long' => [['title' => str_repeat('a', 256), 'body' => '<p>Hi</p>'], 'title', 'The title field must not be greater than 255 characters.'],
]);

it('needs the right to change the deal', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $deal = DealEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    AccessRuleEloquentModel::factory()->deny()->create(['team_id' => $owner->current_team_id, 'resources' => ['deal'], 'actions' => ['update']]);

    actingAs($member)->post(route('deals.notes.store', $deal->id), ['body' => '<p>Hi</p>'])->assertForbidden();

    expect(NoteEloquentModel::query()->count())->toBe(0);
});

it("returns not found for another team's deal", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $deal = DealEloquentModel::factory()->create();

    actingAs($user)->post(route('deals.notes.store', $deal->id), ['body' => '<p>Hi</p>'])->assertNotFound();

    expect(NoteEloquentModel::query()->count())->toBe(0);
});

it('asks a guest to log in', function (): void {
    $deal = DealEloquentModel::factory()->create();

    post(route('deals.notes.store', $deal->id), ['body' => '<p>Hi</p>'])->assertRedirect(route('login'));
});
