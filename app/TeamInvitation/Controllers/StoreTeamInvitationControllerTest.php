<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Group\GroupEloquentModel;
use App\TeamInvitation\Notifications\TeamInvitationNotification;
use App\TeamInvitation\TeamInvitationEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\Notification;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\travelTo;

beforeEach(function (): void {
    Notification::fake();
});

it('invites each address and emails them a link to join', function (): void {
    travelTo('2026-11-14 10:00:00');
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create(['name' => 'Jane Smith']);

    $response = actingAs($owner)->from(route('members'))->post(route('team.invitations.store'), [
        'emails' => 'sam@acme.test, Lee@Acme.test',
        'role' => 'admin',
    ]);

    $response->assertRedirectToRoute('members');
    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->orderBy('email')->get(['email', 'role', 'team_id', 'expires_at'])->toArray())
        ->toBe([
            ['email' => 'lee@acme.test', 'role' => 'admin', 'team_id' => $owner->current_team_id, 'expires_at' => '2026-11-21T10:00:00.000000Z'],
            ['email' => 'sam@acme.test', 'role' => 'admin', 'team_id' => $owner->current_team_id, 'expires_at' => '2026-11-21T10:00:00.000000Z'],
        ]);
    Notification::assertSentOnDemand(
        TeamInvitationNotification::class,
        fn (TeamInvitationNotification $notification, array $channels, AnonymousNotifiable $notifiable): bool => $notifiable->routes['mail'] === 'sam@acme.test'
            && $notification->toMail($notifiable)->subject === "Jane Smith invited you to Jane Smith's Team on MomCRM",
    );
    Notification::assertSentOnDemandTimes(TeamInvitationNotification::class, 2);
    expect(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::InvitationSent->value)->count())->toBe(2);
});

it('skips addresses that already belong to the team', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create(['email' => 'member@acme.test']);
    CreateTeamUser::fromIds(teamId: $owner->current_team_id, userId: $member->id);

    actingAs($owner)
        ->from(route('team.edit'))
        ->post(route('team.invitations.store'), ['emails' => 'member@acme.test'])
        ->assertRedirectToRoute('team.edit');

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->exists())->toBeFalse();
    Notification::assertNothingSent();
});

it('sends a fresh link when an address is invited again', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    actingAs($owner)->post(route('team.invitations.store'), ['emails' => 'sam@acme.test']);
    $firstHash = TeamInvitationEloquentModel::query()->withoutGlobalScopes()->sole()->token_hash;

    actingAs($owner)->post(route('team.invitations.store'), ['emails' => 'sam@acme.test']);

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->sole()->token_hash)->not->toBe($firstHash);
});

it('rejects an address that is not an email', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('team.invitations.store'), ['emails' => 'sam@acme.test, not-an-email'])
        ->assertSessionHasErrors(['email_list.1' => 'not-an-email is not a valid email address.']);

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->exists())->toBeFalse();
});

it('requires at least one address', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('team.invitations.store'), ['emails' => ''])
        ->assertSessionHasErrors(['emails' => 'Add at least one email address.']);
});

it('forbids members who are not owners or admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = UserEloquentModel::factory()->create();
    CreateTeamUser::fromIds(teamId: $owner->current_team_id, userId: $member->id, role: TeamRoleEnum::Member);
    $member->forceFill(['current_team_id' => $owner->current_team_id])->save();

    actingAs($member)
        ->post(route('team.invitations.store'), ['emails' => 'sam@acme.test'])
        ->assertForbidden();

    Notification::assertNothingSent();
});

it('invites people into one of the team groups', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $group = GroupEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);

    actingAs($owner)
        ->post(route('team.invitations.store'), ['emails' => 'sam@acme.test', 'role' => 'member', 'group_id' => $group->id])
        ->assertSessionHasNoErrors();

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->sole()->group_id)->toBe($group->id);
});

it("rejects another team's group", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)
        ->post(route('team.invitations.store'), ['emails' => 'sam@acme.test', 'group_id' => GroupEloquentModel::factory()->create()->id])
        ->assertSessionHasErrors(['group_id' => 'Pick a group from this team.']);

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
});

it('only lets someone send invitations ten times an hour', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    foreach (range(1, 10) as $attempt) {
        actingAs($owner)
            ->post(route('team.invitations.store'), ['emails' => "person{$attempt}@acme.test", 'role' => 'member'])
            ->assertRedirect();
    }

    actingAs($owner)
        ->post(route('team.invitations.store'), ['emails' => 'onemore@acme.test', 'role' => 'member'])
        ->assertTooManyRequests();

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->count())->toBe(10);
});

it('lets only the owner invite someone as an admin, as only the owner changes roles', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    CreateTeamUser::fromIds(teamId: $owner->current_team_id, userId: $admin->id, role: TeamRoleEnum::Admin);

    actingAs($admin)
        ->post(route('team.invitations.store'), ['emails' => 'sam@acme.test', 'role' => 'admin'])
        ->assertForbidden();

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->count())->toBe(0);
    Notification::assertNothingSent();

    actingAs($admin)
        ->post(route('team.invitations.store'), ['emails' => 'sam@acme.test', 'role' => 'member'])
        ->assertSessionHasNoErrors();

    expect(TeamInvitationEloquentModel::query()->withoutGlobalScopes()->sole()->role)->toBe('member');
});
