<?php

declare(strict_types=1);

use App\Auth\AuthSession;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeEloquentModel;
use App\Portal\PortalSession;
use App\TeamUser\TeamRoleEnum;
use App\TeamUser\TeamUserEloquentModel;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\travel;
use function Pest\Laravel\travelTo;
use function Pest\Laravel\withSession;

it('notes when a contact signed in to the portal', function (): void {
    travelTo('2026-12-01 09:00:00');
    $contact = portalContact();
    EmailCodeEloquentModel::factory()->create(['email' => 'mark@coastal.test', 'code_hash' => VerifyEmailCode::hash('123456')]);

    withSession([...emailCodeBrowser(), AuthSession::PENDING_EMAIL => 'mark@coastal.test'])
        ->post(route('auth.code.verify'), ['code' => '123456'])
        ->assertSessionHas(PortalSession::SIGNED_IN_AT, now()->getTimestamp());

    assertAuthenticatedAs($contact, 'portal');
});

it('signs out a browser that signed in before the sign-ins were ended', function (array $change): void {
    travelTo('2026-12-01 09:00:00');
    $contact = portalContact();
    $signedInAt = now()->getTimestamp();

    travel(5)->minutes();
    $contact->update($change);
    $contact->update(['portal_access' => true]);

    actingAs($contact->fresh(), 'portal')
        ->withSession([PortalSession::SIGNED_IN_AT => $signedInAt])
        ->get(route('portal.assets.index'))
        ->assertRedirect(route('login', ['portal' => $contact->team_id]))
        ->assertSessionHasErrors(['email' => 'Sign in again to keep using the company portal.']);

    assertGuest('portal');
})->with([
    'their email address changed, so it may be someone else now' => [['email' => 'replacement@coastal.test']],
    'their access was turned off, even if it is back on' => [['portal_access' => false]],
]);

it('lets a browser that signed in since stay', function (): void {
    travelTo('2026-12-01 09:00:00');
    $contact = portalContact();
    $contact->update(['email' => 'replacement@coastal.test']);

    travel(5)->minutes();

    actingAs($contact->fresh(), 'portal')
        ->withSession([PortalSession::SIGNED_IN_AT => now()->getTimestamp()])
        ->get(route('portal.assets.index'))
        ->assertOk();
});

it('stops the remember-me cookies handed out before the email address changed', function (): void {
    $contact = portalContact(['remember_token' => 'the-old-cookie']);

    $contact->update(['first_name' => 'Marcus']);

    expect($contact->fresh()->only(['remember_token', 'portal_sessions_ended_at']))
        ->toBe(['remember_token' => 'the-old-cookie', 'portal_sessions_ended_at' => null]);

    $contact->update(['email' => 'replacement@coastal.test']);

    expect($contact->fresh()->remember_token)->not->toBe('the-old-cookie')
        ->and($contact->fresh()->portal_sessions_ended_at)->not->toBeNull();
});

it('stops a staff member viewing the portal as a contact once they are no longer an admin', function (): void {
    $contact = portalContact();
    $admin = UserEloquentModel::factory()->inTeam($contact->team_id, TeamRoleEnum::Admin)->create();

    actingAs($admin)->post(route('contacts.view-in-portal', $contact->id))->assertRedirectToRoute('home');

    TeamUserEloquentModel::query()
        ->where('team_id', $contact->team_id)
        ->where('user_id', $admin->id)
        ->update(['role' => TeamRoleEnum::Member->value]);

    $this->get(route('portal.assets.index'))
        ->assertRedirectToRoute('dashboard')
        ->assertSessionMissing(PortalSession::VIEWING_AS);

    assertGuest('portal');
});
