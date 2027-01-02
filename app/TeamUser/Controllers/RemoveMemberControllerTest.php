<?php

declare(strict_types=1);

use App\AiConnection\AiConnectionEloquentModel;
use App\Favorite\FavoriteEloquentModel;
use App\Group\GroupEloquentModel;
use App\Project\ProjectEloquentModel;
use App\TeamUser\TeamUserEloquentModel;
use App\Ticket\TicketEloquentModel;
use App\Ticket\TicketStatusCategoryEnum;
use App\User\UserEloquentModel;
use Illuminate\Support\Str;
use Laravel\Passport\Token;

use function Pest\Laravel\actingAs;

function addToTeam(UserEloquentModel $owner, string $role = 'member'): UserEloquentModel
{
    $user = UserEloquentModel::factory()->create(['current_team_id' => $owner->current_team_id]);
    TeamUserEloquentModel::query()->create(['team_id' => $owner->current_team_id, 'user_id' => $user->id, 'role' => $role]);

    return $user;
}

it('removes a member from the team, its groups, projects and open tickets', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $member = addToTeam($owner);
    $group = GroupEloquentModel::factory()->create(['team_id' => $teamId]);
    $group->members()->attach($member->id, ['role' => 'member']);
    $project = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'lead_id' => $member->id]);
    $project->members()->attach($member->id);
    $openTicket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'assignee_id' => $member->id]);
    $closedTicket = TicketEloquentModel::factory()->create([
        'team_id' => $teamId,
        'assignee_id' => $member->id,
        'status_id' => TicketStatusCategoryEnum::Closed->statusIds()->where('team_id', $teamId)->value('id'),
    ]);

    actingAs($owner)
        ->from(route('members'))
        ->delete(route('members.destroy', $member->id))
        ->assertRedirectToRoute('members')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => "{$member->name} was removed from the team."]);

    expect(TeamUserEloquentModel::query()->where('team_id', $teamId)->where('user_id', $member->id)->exists())->toBeFalse()
        ->and($group->members()->count())->toBe(0)
        ->and($project->members()->count())->toBe(0)
        ->and($project->refresh()->lead_id)->toBeNull()
        ->and($openTicket->refresh()->assignee_id)->toBeNull()
        ->and($closedTicket->refresh()->assignee_id)->toBe($member->id)
        ->and($closedTicket->status_id)->not->toBeNull();
});

it('lets admins remove members but not other admins', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = addToTeam($owner, 'admin');

    actingAs($admin)->delete(route('members.destroy', addToTeam($owner)->id))->assertRedirect();
    actingAs($admin)->delete(route('members.destroy', addToTeam($owner, 'admin')->id))->assertForbidden();
});

it('does not let anyone remove the owner or themselves, or members remove anyone', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $admin = addToTeam($owner, 'admin');
    $member = addToTeam($owner);

    actingAs($admin)->delete(route('members.destroy', $owner->id))->assertForbidden();
    actingAs($admin)->delete(route('members.destroy', $admin->id))->assertForbidden();
    actingAs($member)->delete(route('members.destroy', addToTeam($owner)->id))->assertForbidden();
});

it('returns not found for someone outside the team', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($owner)->delete(route('members.destroy', UserEloquentModel::factory()->create()->id))->assertNotFound();
});

it("goes to the members list when removed from the member's own page", function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = addToTeam($owner);

    actingAs($owner)
        ->from(route('members.show', $member->id))
        ->delete(route('members.destroy', $member->id))
        ->assertRedirectToRoute('members');
});

it('records in the audit log each group, project and ticket the member was taken off', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $teamId = $owner->current_team_id;
    $member = addToTeam($owner);
    $group = GroupEloquentModel::factory()->create(['team_id' => $teamId]);
    $group->members()->attach($member->id, ['role' => 'member']);
    $project = ProjectEloquentModel::factory()->create(['team_id' => $teamId, 'lead_id' => $member->id]);
    $project->members()->attach($member->id);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $teamId, 'assignee_id' => $member->id]);

    actingAs($owner)->delete(route('members.destroy', $member->id))->assertRedirect();

    $groupRow = auditedEvents($group, 'updated')->sole();
    $projectRows = auditedEvents($project, 'updated');
    $ticketRow = auditedEvents($ticket, 'updated')->sole();

    expect($groupRow->old_values)->toEqual(['members' => [$member->id => 'member']])
        ->and($groupRow->new_values)->toEqual(['members' => []])
        ->and($groupRow->user_id)->toBe($owner->id)
        ->and($projectRows->pluck('old_values')->all())->toEqual([['members' => [$member->id]], ['lead_id' => $member->id]])
        ->and($projectRows->pluck('new_values')->all())->toEqual([['members' => []], ['lead_id' => null]])
        ->and($ticketRow->old_values)->toEqual(['assignee_id' => $member->id])
        ->and($ticketRow->new_values)->toEqual(['assignee_id' => null]);
});

it('drops what the member starred in the team, and nothing they starred elsewhere', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = addToTeam($owner);
    $ticket = TicketEloquentModel::factory()->create(['team_id' => $owner->current_team_id]);
    FavoriteEloquentModel::factory()->forFavoritable($ticket, $member)->create();
    FavoriteEloquentModel::factory()->forFavoritable($ticket, $owner)->create();
    $elsewhere = FavoriteEloquentModel::factory()->forFavoritable(TicketEloquentModel::factory()->create(), $member)->create();

    actingAs($owner)->delete(route('members.destroy', $member->id))->assertSessionHasNoErrors();

    expect(FavoriteEloquentModel::query()->withoutGlobalScopes()->where('team_id', $owner->current_team_id)->pluck('user_id')->all())->toBe([$owner->id])
        ->and($elsewhere->fresh())->not->toBeNull();
});

it('disconnects the AI apps the member connected to the team, and nothing they connected elsewhere', function (): void {
    $owner = UserEloquentModel::factory()->withPersonalTeam()->create();
    $member = addToTeam($owner);
    $here = AiConnectionEloquentModel::factory()->create(['user_id' => $member->id, 'team_id' => $owner->current_team_id]);
    $owners = AiConnectionEloquentModel::factory()->create(['user_id' => $owner->id, 'team_id' => $owner->current_team_id]);
    $elsewhere = AiConnectionEloquentModel::factory()->create(['user_id' => $member->id]);

    foreach ([$here, $owners, $elsewhere] as $connection) {
        Token::query()->forceCreate(['id' => Str::random(80), 'user_id' => $connection->user_id, 'client_id' => $connection->client_id, 'revoked' => false, 'expires_at' => now()->addHour()]);
    }

    actingAs($owner)->delete(route('members.destroy', $member->id))->assertSessionHasNoErrors();

    expect(AiConnectionEloquentModel::query()->pluck('id')->all())->toEqualCanonicalizing([$owners->id, $elsewhere->id])
        ->and(Token::query()->where('revoked', true)->pluck('client_id')->all())->toBe([$here->client_id]);
});
