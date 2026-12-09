<?php

declare(strict_types=1);

use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\Notifications\EmailCodeNotification;
use App\User\UserEloquentModel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

beforeEach(function (): void {
    Notification::fake();
});

it('emails a new code to the address waiting to be confirmed', function (): void {
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test', 'pending_email' => 'new@acme.test']);

    actingAs($user)
        ->post(route('profile.email.resend'))
        ->assertRedirect(route('profile.edit'));

    Notification::assertSentOnDemand(
        EmailCodeNotification::class,
        fn (EmailCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'new@acme.test'
            && $notification->purpose === EmailCodePurposeEnum::ChangeEmail,
    );
});

it('emails nothing when no new address is waiting', function (): void {
    actingAs(UserEloquentModel::factory()->create())
        ->post(route('profile.email.resend'))
        ->assertRedirect(route('profile.edit'));

    Notification::assertNothingSent();
});

it('sends a guest to log in', function (): void {
    post(route('profile.email.resend'))->assertRedirect(route('login'));
});
