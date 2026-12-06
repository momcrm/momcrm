<?php

declare(strict_types=1);

use App\Auth\Actions\RefuseSignUp;
use App\Auth\AuthSession;
use App\User\UserEloquentModel;
use Inertia\Testing\AssertableInertia as Assert;

use function Pest\Laravel\get;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    config()->set('app.open_signup', true);
});

it('asks the name of a person whose email is proven', function (): void {
    withSession([AuthSession::VERIFIED_EMAIL => 'sam@acme.test', AuthSession::SUGGESTED_NAME => ['first_name' => 'Sam', 'last_name' => 'Lee']])
        ->get(route('signup.profile'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('auth/create-account')
            ->where('email', 'sam@acme.test')
            ->where('suggestedName', ['first_name' => 'Sam', 'last_name' => 'Lee']),
        );
});

it('starts over without a proven email', function (): void {
    get(route('signup.profile'))->assertRedirectToRoute('signup');
});

it('turns an address without an invitation away when sign-up is closed', function (): void {
    config()->set('app.open_signup', false);
    UserEloquentModel::factory()->withPersonalTeam()->create();

    withSession([AuthSession::VERIFIED_EMAIL => 'sam@acme.test'])
        ->get(route('signup.profile'))
        ->assertRedirectToRoute('login')
        ->assertSessionHas(AuthSession::SIGN_UP_REFUSED, RefuseSignUp::message());
});
