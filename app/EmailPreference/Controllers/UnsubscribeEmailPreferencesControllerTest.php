<?php

declare(strict_types=1);

use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\EmailPreferenceSourceEnum;

use function Pest\Laravel\get;
use function Pest\Laravel\post;

it("unsubscribes someone when their mail program's own button is pressed", function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->subscribed()->create();

    // A mail program posts this itself: it has no session and no CSRF token.
    post(route('email-preferences.unsubscribe', $preference->token), ['List-Unsubscribe' => 'One-Click'])->assertNoContent();

    expect($preference->refresh()->only(['status', 'source']))->toBe(['status' => 'unsubscribed', 'source' => 'person']);
});

it('makes a choice staff recorded the person\'s own', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed(EmailPreferenceSourceEnum::Staff)->create();

    post(route('email-preferences.unsubscribe', $preference->token))->assertNoContent();

    expect($preference->refresh()->source)->toBe('person');
});

it('leaves someone who already unsubscribed as they are', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed()->create(['updated_at' => '2026-01-01 00:00:00']);

    post(route('email-preferences.unsubscribe', $preference->token))->assertNoContent();

    expect($preference->refresh()->updated_at?->toDateString())->toBe('2026-01-01');
});

it('does not know a token nobody has', function (): void {
    post(route('email-preferences.unsubscribe', str_repeat('a', 40)))->assertNotFound();
});

it('unsubscribes nobody because a link was only looked at', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->subscribed()->create();

    get(route('email-preferences.unsubscribe', $preference->token))->assertNotFound();

    expect($preference->refresh()->status)->toBe('subscribed');
});
