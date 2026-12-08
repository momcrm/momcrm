<?php

declare(strict_types=1);

use App\LeadForm\LeadFormEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\post;

it('gives the form a new address, and the old one stops working', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $form = LeadFormEloquentModel::factory()->create(['team_id' => $user->current_team_id]);
    $oldToken = $form->token;

    actingAs($user)->post(route('lead-form-settings.token'))->assertRedirect()->assertSessionHasNoErrors();

    $newToken = $form->fresh()->token;

    expect($newToken)->not->toBe($oldToken)->toMatch('/^[A-Za-z0-9]{32}$/');
    get(route('lead-forms.show', $oldToken))->assertNotFound();
    get(route('lead-forms.show', $newToken))->assertOk();
});

it('returns not found before the form is first saved', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)->post(route('lead-form-settings.token'))->assertNotFound();
});

it('is for owners and admins only', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $form = LeadFormEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($member)->post(route('lead-form-settings.token'))->assertForbidden();

    expect($form->fresh()->token)->toBe($form->token);
});

it('asks a guest to log in', function (): void {
    post(route('lead-form-settings.token'))->assertRedirect(route('login'));
});
