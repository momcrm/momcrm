<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Contact\ContactEloquentModel;
use App\Portal\PortalSession;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\assertGuest;

it('signs a staff member viewing as a contact out of the portal but not out of the app', function (): void {
    $contact = ContactEloquentModel::factory()->withPortalAccess()->create();
    $staff = UserEloquentModel::factory()->inTeam($contact->team_id, TeamRoleEnum::Admin)->create();

    actingAs($staff)
        ->actingAs($contact, 'portal')
        ->withSession([PortalSession::VIEWING_AS => $staff->id])
        ->post(route('logout'))
        ->assertRedirectToRoute('login');

    assertGuest('portal');
    assertAuthenticatedAs($staff, 'web');
});

it('records a contact signing out against their team, but not a staff member who stops viewing as them', function (): void {
    $contact = portalContact();
    $staff = UserEloquentModel::factory()->inTeam($contact->team_id, TeamRoleEnum::Admin)->create();

    actingAs($staff)
        ->actingAs($contact, 'portal')
        ->withSession([PortalSession::VIEWING_AS => $staff->id])
        ->post(route('logout'));

    expect(ActivityEloquentModel::query()->where('type', 'portal_signed_out')->exists())->toBeFalse();

    $this->flushSession();
    auth('web')->logout();

    actingAs($contact, 'portal')->post(route('logout'))->assertRedirectToRoute('login', ['portal' => $contact->team_id]);

    $activity = ActivityEloquentModel::query()->where('type', 'portal_signed_out')->sole();

    expect($activity->team_id)->toBe($contact->team_id)
        ->and($activity->user_id)->toBeNull()
        ->and($activity->subject_id)->toBe($contact->id)
        ->and($activity->details)->toEqual(['actor_name' => 'Mark Ellis']);
});
