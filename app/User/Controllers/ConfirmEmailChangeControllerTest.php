<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodePurposeEnum;
use App\User\Notifications\EmailChangedNotification;
use App\User\UserEloquentModel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\post;

function changeEmailCodeFor(string $email, string $code = '123456'): EmailCodeEloquentModel
{
    return EmailCodeEloquentModel::factory()->create([
        'email' => $email,
        'purpose' => EmailCodePurposeEnum::ChangeEmail->value,
        'code_hash' => VerifyEmailCode::hash($code),
    ]);
}

it('makes the new address their email once its code is entered, and tells the old address', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test', 'pending_email' => 'new@acme.test']);
    changeEmailCodeFor('new@acme.test');

    actingAs($user)
        ->withSession(emailCodeBrowser())
        ->post(route('profile.email.confirm'), ['code' => '123456'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->email)->toBe('new@acme.test')
        ->and($user->pending_email)->toBeNull()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::ProfileUpdated->value)->sole()->details)->toBe(['fields' => ['email']]);

    Notification::assertSentOnDemand(
        EmailChangedNotification::class,
        fn (EmailChangedNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'old@acme.test'
            && $notification->newEmail === 'new@acme.test',
    );
});

it('keeps the email as it is when the code is wrong', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test', 'pending_email' => 'new@acme.test']);
    changeEmailCodeFor('new@acme.test');

    actingAs($user)
        ->withSession(emailCodeBrowser())
        ->post(route('profile.email.confirm'), ['code' => '000000'])
        ->assertSessionHasErrors(['code' => "That code isn't right. Check the email and try again."]);

    expect($user->refresh()->only(['email', 'pending_email']))->toBe(['email' => 'old@acme.test', 'pending_email' => 'new@acme.test']);
    Notification::assertNothingSent();
});

it('does not take a code sent to another address', function (): void {
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test', 'pending_email' => 'victim@acme.test']);
    changeEmailCodeFor('mine@acme.test');

    actingAs($user)
        ->withSession(emailCodeBrowser())
        ->post(route('profile.email.confirm'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => 'That code has expired. Send a new one.']);

    expect($user->refresh()->email)->toBe('old@acme.test');
});

it('does not take a code meant for signing in', function (): void {
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test', 'pending_email' => 'new@acme.test']);
    EmailCodeEloquentModel::factory()->create(['email' => 'new@acme.test', 'purpose' => EmailCodePurposeEnum::SignIn->value, 'code_hash' => VerifyEmailCode::hash('123456')]);

    actingAs($user)
        ->withSession(emailCodeBrowser())
        ->post(route('profile.email.confirm'), ['code' => '123456'])
        ->assertSessionHasErrors('code');

    expect($user->refresh()->email)->toBe('old@acme.test');
});

it('refuses an address another account took in the meantime', function (): void {
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test', 'pending_email' => 'new@acme.test']);
    UserEloquentModel::factory()->create(['email' => 'new@acme.test']);
    changeEmailCodeFor('new@acme.test');

    actingAs($user)
        ->withSession(emailCodeBrowser())
        ->post(route('profile.email.confirm'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => 'Another account uses that email address now. Cancel this change and choose another address.']);

    expect($user->refresh()->email)->toBe('old@acme.test');
});

it('has nothing to confirm when no new address is waiting', function (): void {
    $user = UserEloquentModel::factory()->create(['email' => 'old@acme.test']);

    actingAs($user)
        ->post(route('profile.email.confirm'), ['code' => '123456'])
        ->assertSessionHasErrors(['code' => 'There is no new email address waiting to be confirmed.']);
});

it('sends a guest to log in', function (): void {
    post(route('profile.email.confirm'), ['code' => '123456'])->assertRedirect(route('login'));
});
