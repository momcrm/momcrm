<?php

namespace Tests\Feature\Auth;

use App\User\UserEloquentModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PasswordConfirmationTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirm_password_screen_can_be_rendered()
    {
        $user = UserEloquentModel::factory()->create();

        $response = $this->actingAs($user)->get(route('password.confirm'));

        $response->assertOk();

        $response->assertInertia(fn (Assert $page) => $page
            ->component('auth/confirm-password'),
        );
    }

    public function test_password_confirmation_requires_authentication()
    {
        $response = $this->get(route('password.confirm'));

        $response->assertRedirect(route('login'));
    }

    public function test_a_password_does_not_confirm_who_someone_is()
    {
        $this->actingAs(UserEloquentModel::factory()->create())
            ->postJson(route('password.confirm.store'), ['password' => 'password'])
            ->assertJsonValidationErrorFor('password')
            ->assertSessionMissing('auth.password_confirmed_at');
    }

    public function test_a_password_confirms_who_someone_is_until_emails_are_sent()
    {
        config(['mail.default' => 'log']);

        $this->actingAs(UserEloquentModel::factory()->create())
            ->postJson(route('password.confirm.store'), ['password' => 'wrong'])
            ->assertJsonValidationErrorFor('password');

        $this->postJson(route('password.confirm.store'), ['password' => 'password'])
            ->assertCreated()
            ->assertSessionHas('auth.password_confirmed_at');
    }
}
