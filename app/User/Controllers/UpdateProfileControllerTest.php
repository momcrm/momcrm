<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Auth\AuthSession;
use App\EmailCode\EmailCodePurposeEnum;
use App\EmailCode\Notifications\EmailCodeNotification;
use App\User\Actions\RequestEmailChange;
use App\User\FormRequests\UpdateProfileFormRequest;
use App\User\UserEloquentModel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;

it('saves the name, and keeps a new email address aside until its code is entered', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->create(['email' => 'sam@acme.test']);

    actingAs($user)
        ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => time()])
        ->patch(route('profile.update'), [
            'first_name' => ' Test ',
            'last_name' => 'User',
            'email' => 'Test@Example.com',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect($user->only(['first_name', 'last_name', 'name']))->toBe(['first_name' => 'Test', 'last_name' => 'User', 'name' => 'Test User'])
        ->and($user->email)->toBe('sam@acme.test')
        ->and($user->pending_email)->toBe('test@example.com')
        ->and($user->email_verified_at)->not->toBeNull();

    Notification::assertSentOnDemand(
        EmailCodeNotification::class,
        fn (EmailCodeNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'test@example.com'
            && $notification->purpose === EmailCodePurposeEnum::ChangeEmail,
    );
});

it("asks someone to confirm it's them before a new email address is kept", function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->create(['email' => 'sam@acme.test']);

    actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'thief@example.com',
        ])
        ->assertRedirect(route('password.confirm'))
        ->assertSessionHas(UpdateProfileFormRequest::REQUESTED_EMAIL, 'thief@example.com');

    $user->refresh();

    expect($user->email)->toBe('sam@acme.test')
        ->and($user->pending_email)->toBeNull()
        ->and($user->name)->toBe('Test User');

    Notification::assertNothingSent();
});

it('stops an account asking for new email addresses over and over', function (): void {
    Notification::fake();
    $user = UserEloquentModel::factory()->create();
    $profile = ['first_name' => 'Test', 'last_name' => 'User'];

    foreach (range(1, RequestEmailChange::MAX_PER_HOUR) as $attempt) {
        actingAs($user)
            ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => time()])
            ->patch(route('profile.update'), [...$profile, 'email' => "stranger{$attempt}@example.com"])
            ->assertRedirect(route('profile.edit'));
    }

    actingAs($user)
        ->withSession([AuthSession::PASSWORD_CONFIRMED_AT => time()])
        ->patch(route('profile.update'), [...$profile, 'email' => 'onemore@example.com'])
        ->assertTooManyRequests();

    Notification::assertSentOnDemandTimes(EmailCodeNotification::class, RequestEmailChange::MAX_PER_HOUR);
});

it('requires a first and a last name', function (): void {
    $user = UserEloquentModel::factory()->create(['name' => 'Ada Lovelace', 'first_name' => 'Ada', 'last_name' => 'Lovelace']);

    actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), ['first_name' => 'Ada', 'last_name' => ' ', 'email' => $user->email])
        ->assertSessionHasErrors('last_name');

    expect($user->refresh()->name)->toBe('Ada Lovelace');
});

it('rejects an email already taken regardless of case', function (): void {
    UserEloquentModel::factory()->create(['email' => 'taken@example.com']);

    actingAs(UserEloquentModel::factory()->create())
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => 'Taken@Example.com',
        ])
        ->assertSessionHasErrors('email')
        ->assertRedirect(route('profile.edit'));
});

it('keeps the email verified when the email address is unchanged', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->patch(route('profile.update'), [
            'first_name' => 'Test',
            'last_name' => 'User',
            'email' => $user->email,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('profile.edit'));

    expect($user->refresh()->email_verified_at)->not->toBeNull();
});

it('records which profile fields changed, without their values', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)->patch(route('profile.update'), [
        'first_name' => 'Brand',
        'last_name' => 'New',
        'email' => $user->email,
    ]);

    $activity = ActivityEloquentModel::query()->where('type', ActivityTypeEnum::ProfileUpdated->value)->sole();

    expect($activity->details)->toBe(['fields' => ['name']]);
});

it('records nothing when the profile is saved unchanged', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)->patch(route('profile.update'), [
        'first_name' => $user->first_name,
        'last_name' => $user->last_name,
        'email' => $user->email,
    ]);

    expect(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::ProfileUpdated->value)->exists())->toBeFalse();
});

it('saves a job title and timezone, and clears them when left empty', function (): void {
    $user = UserEloquentModel::factory()->create();
    $profile = ['first_name' => $user->first_name, 'last_name' => $user->last_name, 'email' => $user->email];

    actingAs($user)
        ->patch(route('profile.update'), [...$profile, 'job_title' => '  Head of Support ', 'timezone' => 'Australia/Perth'])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->only(['job_title', 'timezone']))->toBe(['job_title' => 'Head of Support', 'timezone' => 'Australia/Perth']);

    actingAs($user)
        ->patch(route('profile.update'), [...$profile, 'job_title' => '', 'timezone' => ''])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->only(['job_title', 'timezone']))->toBe(['job_title' => null, 'timezone' => null]);
});

it('keeps the job title and timezone when a save leaves them out', function (): void {
    $user = UserEloquentModel::factory()->create(['job_title' => 'Designer', 'timezone' => 'Europe/London']);

    actingAs($user)
        ->patch(route('profile.update'), ['first_name' => 'New', 'last_name' => 'Name', 'email' => $user->email])
        ->assertSessionHasNoErrors();

    expect($user->refresh()->only(['job_title', 'timezone']))->toBe(['job_title' => 'Designer', 'timezone' => 'Europe/London']);
});

it('rejects a timezone that does not exist', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->from(route('profile.edit'))
        ->patch(route('profile.update'), ['first_name' => $user->first_name, 'last_name' => $user->last_name, 'email' => $user->email, 'timezone' => 'Mars/Olympus'])
        ->assertSessionHasErrors('timezone');

    expect($user->refresh()->timezone)->toBeNull();
});
