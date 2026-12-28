<?php

declare(strict_types=1);

use App\Team\TeamEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

it("takes the team's logo off and deletes its file", function (): void {
    Storage::fake('local');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = TeamEloquentModel::query()->findOrFail($user->current_team_id);
    $team->update(['logo_path' => "team-logos/{$team->id}/one.png"]);
    Storage::disk('local')->put((string) $team->logo_path, 'png');

    actingAs($user)->delete(route('team.logo.destroy'))->assertRedirect(route('team.edit'));

    expect($team->refresh()->logo_path)->toBeNull();
    Storage::disk('local')->assertMissing("team-logos/{$team->id}/one.png");
});

it('forbids members who do not own the team from removing its logo', function (): void {
    $team = TeamEloquentModel::factory()->create(['logo_path' => 'team-logos/x/one.png']);
    $member = UserEloquentModel::factory()->create(['current_team_id' => $team->id]);
    CreateTeamUser::fromIds(teamId: $team->id, userId: $member->id);

    actingAs($member)->delete(route('team.logo.destroy'))->assertForbidden();

    expect($team->refresh()->logo_path)->toBe('team-logos/x/one.png');
});
