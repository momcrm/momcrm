<?php

declare(strict_types=1);

use App\AuditLog\AuditLogEloquentModel;
use App\EmailPreference\EmailPreferenceEloquentModel;
use App\EmailPreference\EmailPreferenceSourceEnum;
use App\Team\TeamEloquentModel;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Date;

use function Pest\Laravel\put;

it('unsubscribes the person, as their own choice', function (): void {
    Date::setTestNow('2026-12-24 09:00:00');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $preference = EmailPreferenceEloquentModel::factory()->subscribed(EmailPreferenceSourceEnum::Staff)->create(['team_id' => $user->current_team_id, 'changed_by' => $user->id]);

    put(route('email-preferences.update', $preference->token), ['status' => 'unsubscribed'])
        ->assertRedirect(route('email-preferences.show', $preference->token));

    expect($preference->fresh()->only(['status', 'source', 'changed_by']))->toEqual([
        'status' => 'unsubscribed',
        'source' => 'person',
        'changed_by' => null,
    ])->and($preference->fresh()->status_changed_at?->toDateTimeString())->toBe('2026-12-24 09:00:00');
});

it('lets them subscribe again', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed()->create();

    put(route('email-preferences.update', $preference->token), ['status' => 'subscribed'])->assertRedirect();

    expect($preference->fresh()->only(['status', 'source']))->toEqual(['status' => 'subscribed', 'source' => 'person']);
});

it('keeps a record of the change without the link in it', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->create();

    put(route('email-preferences.update', $preference->token), ['status' => 'unsubscribed'])->assertRedirect();

    $audit = AuditLogEloquentModel::query()->where('auditable_id', $preference->id)->where('event', 'updated')->sole();

    expect($audit->user_id)->toBeNull()
        ->and($audit->new_values)->toHaveKey('status', 'unsubscribed')
        ->and($audit->new_values)->not->toHaveKey('token');
});

it('leaves who set it alone when nothing changes', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->unsubscribed(EmailPreferenceSourceEnum::Staff)->create();

    put(route('email-preferences.update', $preference->token), ['status' => 'unsubscribed'])->assertRedirect();

    expect($preference->fresh()->source)->toBe('staff');
});

it('takes an unsubscribe while the team is suspended', function (): void {
    $preference = EmailPreferenceEloquentModel::factory()->create(['team_id' => TeamEloquentModel::factory()->suspended()]);

    put(route('email-preferences.update', $preference->token), ['status' => 'unsubscribed'])->assertRedirect();

    expect($preference->fresh()->status)->toBe('unsubscribed');
});

it('refuses anything but subscribed or unsubscribed', function (mixed $status): void {
    $preference = EmailPreferenceEloquentModel::factory()->create();

    put(route('email-preferences.update', $preference->token), ['status' => $status])->assertSessionHasErrors('status');

    expect($preference->fresh()->status)->toBeNull();
})->with(['nothing' => [null], 'something else' => ['paused']]);

it('returns not found for a link that is not there', function (): void {
    put(route('email-preferences.update', str_repeat('a', 40)), ['status' => 'unsubscribed'])->assertNotFound();
});
