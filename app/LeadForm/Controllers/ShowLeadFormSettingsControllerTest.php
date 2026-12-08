<?php

declare(strict_types=1);

use App\LeadForm\LeadFormEloquentModel;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('shows a form not yet saved as off, asking for the default fields, without an address', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->get(route('lead-form-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('settings/lead-form')
            ->where('form.is_enabled', false)
            ->where('form.fields', ['first_name' => true, 'last_name' => false, 'email' => true, 'phone' => false, 'organization' => false, 'message' => false])
            ->where('form.url', null)
            ->where('defaultThankYou', 'Thank you. We will be in touch soon.')
            ->where('fieldOptions.0', ['value' => 'first_name', 'label' => 'First name'])
            ->where('members.0.id', $user->id),
        );
});

it('shows the saved form with its address', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $form = LeadFormEloquentModel::factory()->create([
        'team_id' => $user->current_team_id,
        'fields' => ['organization' => true, 'email' => false],
        'owner_id' => $user->id,
        'thank_you_message' => 'Talk soon.',
    ]);

    actingAs($user)
        ->get(route('lead-form-settings.edit'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('form.is_enabled', true)
            ->where('form.fields', ['email' => false, 'organization' => true])
            ->where('form.owner_id', $user->id)
            ->where('form.thank_you_message', 'Talk soon.')
            ->where('form.url', route('lead-forms.show', $form->token)),
        );
});

it('is for owners and admins only', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->inTeam($owner->current_team_id)->create();

    actingAs($member)->get(route('lead-form-settings.edit'))->assertForbidden();
});

it('asks a guest to log in', function (): void {
    get(route('lead-form-settings.edit'))->assertRedirect(route('login'));
});
