<?php

declare(strict_types=1);

use App\EmailPreference\EmailPreferenceEloquentModel;
use App\Team\TeamEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;

it('shows anyone with the link whose emails they are and what was last said', function (): void {
    $team = TeamEloquentModel::factory()->create(['name' => 'Harbour Dental']);
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['team_id' => $team->id, 'email' => 'ada@example.com']);

    get(route('email-preferences.show', $preference->token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('email-preferences/show')
            ->where('teamName', 'Harbour Dental')
            ->where('email', 'ada@example.com')
            ->where('status', 'unsubscribed')
            ->where('token', $preference->token),
        );
});

it('changes nothing when the link is opened', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->create();

    get(route('email-preferences.show', $preference->token))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('status', null));

    expect($preference->fresh()->status)->toBeNull();
});

it('still shows it while the team is suspended', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->create(['team_id' => TeamEloquentModel::factory()->suspended()]);

    get(route('email-preferences.show', $preference->token))->assertOk();
});

it('returns not found for a link that is not there', function (): void {
    get(route('email-preferences.show', str_repeat('a', 40)))->assertNotFound();
});
