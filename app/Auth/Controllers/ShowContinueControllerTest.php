<?php

declare(strict_types=1);

use App\Auth\Actions\RefuseSignUp;
use App\Auth\AuthSession;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;
use function Pest\Laravel\withSession;

it('shows the email-first sign-up page, prefilled from the link', function (): void {
    get(route('signup', ['email' => 'sam@acme.test']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/continue')
            ->where('mode', 'sign_up')
            ->where('email', 'sam@acme.test')
            ->where('socialProviders', []),
        );
});

it('shows the same page for logging in', function (): void {
    get(route('login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/continue')->where('mode', 'log_in'));
});

it('offers Google and Microsoft only when their keys are set', function (): void {
    config([
        'services.google.client_id' => 'google-id',
        'services.google.client_secret' => 'google-secret',
    ]);

    get(route('signup'))->assertInertia(fn (Assert $page) => $page
        ->where('socialProviders', [['value' => 'google', 'label' => 'Google']]));
});

it('sends people who are already signed in to their dashboard', function (): void {
    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->get(route('signup'))
        ->assertRedirect(route('dashboard'));
});

it('sends the old /register address to /signup', function (): void {
    get('/register')->assertMovedPermanently()->assertRedirect('/signup');
});

it('tells someone turned away that this MomCRM is invite-only', function (): void {
    config()->set('app.open_signup', false);
    UserEloquentModel::factory()->withPersonalTeam()->create();

    withSession([AuthSession::SIGN_UP_REFUSED => RefuseSignUp::message()])
        ->get(route('login'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('signUpRefused', RefuseSignUp::message())
            ->where('canSignUp', false));
});
