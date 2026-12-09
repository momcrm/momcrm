<?php

declare(strict_types=1);

use App\User\FormRequests\UpdateProfileFormRequest;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia;

use function Pest\Laravel\actingAs;

it('renders the profile settings page', function (): void {
    actingAs(UserEloquentModel::factory()->create())
        ->get(route('profile.edit'))
        ->assertOk();
});

it("hands the form the address someone typed before confirming it's them, once", function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->withSession([UpdateProfileFormRequest::REQUESTED_EMAIL => 'new@acme.test'])
        ->get(route('profile.edit'))
        ->assertInertia(fn (AssertableInertia $page) => $page->where('requestedEmail', 'new@acme.test'))
        ->assertSessionMissing(UpdateProfileFormRequest::REQUESTED_EMAIL);
});
