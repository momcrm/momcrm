<?php

declare(strict_types=1);

use App\LeadForm\LeadFormEloquentModel;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\put;

it('saves the form, giving it an address the first time', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->from(route('lead-form-settings.edit'))
        ->put(route('lead-form-settings.update'), [
            'is_enabled' => true,
            'fields' => ['first_name' => true, 'email' => false, 'message' => false],
            'owner_id' => $user->id,
            'thank_you_message' => ' Talk soon. ',
        ])
        ->assertRedirect(route('lead-form-settings.edit'))
        ->assertSessionHasNoErrors();

    $form = LeadFormEloquentModel::query()->sole();

    expect($form->only(['team_id', 'is_enabled', 'fields', 'owner_id', 'thank_you_message']))->toEqual([
        'team_id' => $user->current_team_id,
        'is_enabled' => true,
        'fields' => ['first_name' => true, 'email' => false, 'message' => false],
        'owner_id' => $user->id,
        'thank_you_message' => 'Talk soon.',
    ])->and($form->token)->toMatch('/^[A-Za-z0-9]{32}$/');
});

it('keeps the address when the form is saved again', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $form = LeadFormEloquentModel::factory()->create(['team_id' => $user->current_team_id, 'owner_id' => $user->id]);

    actingAs($user)
        ->put(route('lead-form-settings.update'), ['is_enabled' => false, 'fields' => ['organization' => true], 'owner_id' => null, 'thank_you_message' => ''])
        ->assertSessionHasNoErrors();

    expect($form->fresh()->only(['token', 'is_enabled', 'fields', 'owner_id', 'thank_you_message']))->toEqual([
        'token' => $form->token,
        'is_enabled' => false,
        'fields' => ['organization' => true],
        'owner_id' => null,
        'thank_you_message' => null,
    ])->and(LeadFormEloquentModel::query()->count())->toBe(1);
});

it('checks what is saved', function (array $sent, string $field, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sent = array_map(fn (mixed $value): mixed => $value === 'outsider' ? UserEloquentModel::factory()->withPersonalTeam()->create()->id : $value, $sent);

    actingAs($user)
        ->put(route('lead-form-settings.update'), [...['is_enabled' => true, 'fields' => ['first_name' => true]], ...$sent])
        ->assertSessionHasErrors([$field => $message]);

    expect(LeadFormEloquentModel::query()->count())->toBe(0);
})->with([
    'no name to ask for' => [['fields' => ['email' => true, 'message' => false]], 'fields', 'Ask for a first name or an organisation, so every lead has a name.'],
    'a field there is not' => [['fields' => ['first_name' => true, 'password' => true]], 'fields', 'Choose from the fields the form can ask for.'],
    'someone outside the team' => [['owner_id' => 'outsider'], 'owner_id', 'Choose someone in your team.'],
    'a thank you too long' => [['thank_you_message' => str_repeat('a', 1001)], 'thank_you_message', 'The thank you message field must not be greater than 1000 characters.'],
]);

it('lets an admin save it, but not a member', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = UserEloquentModel::factory()->inTeam($owner->current_team_id, TeamRoleEnum::Admin)->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();
    $sent = ['is_enabled' => true, 'fields' => ['first_name' => true]];

    actingAs($member)->put(route('lead-form-settings.update'), $sent)->assertForbidden();
    expect(LeadFormEloquentModel::query()->count())->toBe(0);

    actingAs($admin)->put(route('lead-form-settings.update'), $sent)->assertSessionHasNoErrors();
    expect(LeadFormEloquentModel::query()->sole()->team_id)->toBe($owner->current_team_id);
});

it('asks a guest to log in', function (): void {
    put(route('lead-form-settings.update'), ['is_enabled' => true])->assertRedirect(route('login'));
});
