<?php

declare(strict_types=1);

use App\LeadForm\LeadFormEloquentModel;
use App\Team\TeamEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

it('shows the form to anyone, with the fields it asks for in order and the team it is for', function (): void {
    $team = TeamEloquentModel::factory()->create(['name' => 'Harbour Dental']);
    $form = LeadFormEloquentModel::factory()->create(['team_id' => $team->id, 'fields' => ['message' => false, 'email' => true, 'organization' => true]]);

    get(route('lead-forms.show', $form->token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('forms/lead')
            ->where('teamName', 'Harbour Dental')
            ->where('fields', [
                ['name' => 'email', 'label' => 'Email', 'required' => true],
                ['name' => 'organization', 'label' => 'Organisation', 'required' => true],
                ['name' => 'message', 'label' => 'Message', 'required' => false],
            ])
            ->where('token', $form->token)
            ->where('honeypot', 'fax')
            ->where('thankYou', null),
        );
});

it('returns not found for a form that is off, of a suspended team, or not there', function (Closure $token): void {
    get(route('lead-forms.show', $token()))->assertNotFound();
})->with([
    'off' => [fn (): string => LeadFormEloquentModel::factory()->disabled()->create()->token],
    'of a suspended team' => [fn (): string => LeadFormEloquentModel::factory()->create(['team_id' => TeamEloquentModel::factory()->suspended()])->token],
    'not there' => [fn (): string => str_repeat('a', 32)],
]);
