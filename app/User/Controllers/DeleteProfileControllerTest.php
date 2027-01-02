<?php

declare(strict_types=1);

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\AiConnection\AiConnectionEloquentModel;
use App\AuditLog\AuditLogEloquentModel;
use App\Shared\MorphMapKeyEnum;
use App\Team\BeforeTeamIsDeleted;
use App\Team\TeamEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\assertModelMissing;

it('deletes the account and logs the user out', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->delete(route('profile.destroy'))
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    assertGuest();
    expect($user->fresh())->toBeNull();
});

it('deletes the teams the user owns', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $personalTeam = TeamEloquentModel::query()->findOrFail($user->current_team_id);

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->delete(route('profile.destroy'))
        ->assertSessionHasNoErrors();

    assertModelMissing($personalTeam);
});

it('keeps the account until they confirm it is them, whatever password is sent', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('password.confirm'));

    expect($user->fresh())->not->toBeNull()
        ->and(TeamEloquentModel::query()->find($user->current_team_id))->not->toBeNull();
});

it('removes the users account activity and audit rows but keeps team history', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sharedTeam = TeamEloquentModel::factory()->create();
    CreateTeamUser::fromIds(teamId: $sharedTeam->id, userId: $user->id);
    RecordActivity::for(type: ActivityTypeEnum::SignedIn, userId: $user->id);
    $teamActivity = RecordActivity::for(type: ActivityTypeEnum::TeamSwitched, userId: $user->id, teamId: $sharedTeam->id);

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->delete(route('profile.destroy'))
        ->assertSessionHasNoErrors();

    expect(ActivityEloquentModel::query()->whereNull('team_id')->exists())->toBeFalse()
        ->and(AuditLogEloquentModel::query()->where('auditable_type', MorphMapKeyEnum::User->value)->where('auditable_id', $user->id)->exists())->toBeFalse()
        ->and(ActivityEloquentModel::query()->findOrFail($teamActivity->getId()->toString())->user_id)->toBeNull();
});

it('deletes a passwordless account', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['password' => null]);

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->delete(route('profile.destroy'))
        ->assertRedirect('/');

    expect($user->fresh())->toBeNull();
});

it('deletes the files of the teams the user owns, and not of a team they are only in', function (): void {
    Storage::fake('local');
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $ownTeamId = $user->current_team_id;
    $sharedTeam = TeamEloquentModel::factory()->create();
    CreateTeamUser::fromIds(teamId: $sharedTeam->id, userId: $user->id);
    Storage::disk('local')->put("attachments/{$ownTeamId}/quote.pdf", 'quote');
    Storage::disk('local')->put("attachments/{$sharedTeam->id}/invoice.pdf", 'invoice');

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->delete(route('profile.destroy'))
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing("attachments/{$ownTeamId}/quote.pdf");
    Storage::disk('local')->assertExists("attachments/{$sharedTeam->id}/invoice.pdf");
});

it('keeps the account and its teams, and says so, when what must happen to a team first fails', function (): void {
    app()->instance(BeforeTeamIsDeleted::class, new BeforeTeamIsDeleted()->using(fn () => throw new RuntimeException('Billing is down')));
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->withSession(confirmedIdentity())
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'))
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Your account could not be deleted just now, so nothing was removed. Try again in a moment.']);

    expect($user->fresh())->not->toBeNull()
        ->and(TeamEloquentModel::query()->find($user->current_team_id))->not->toBeNull();
});

it('disconnects every AI app of theirs, and those others connected to a team that goes with them', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $theirs = AiConnectionEloquentModel::factory()->create(['user_id' => $user->id]);
    $teammates = AiConnectionEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    foreach ([$theirs, $teammates] as $connection) {
        $token = Token::query()->forceCreate(['id' => Str::random(80), 'user_id' => $connection->user_id, 'client_id' => $connection->client_id, 'revoked' => false, 'expires_at' => now()->addHour()]);
        RefreshToken::query()->forceCreate(['id' => Str::random(80), 'access_token_id' => $token->getKey(), 'revoked' => false, 'expires_at' => now()->addMonth()]);
    }

    actingAs($user)->withSession(confirmedIdentity())->delete(route('profile.destroy'))->assertSessionHasNoErrors();

    expect(AiConnectionEloquentModel::query()->count())->toBe(0)
        ->and(Token::query()->sole())->client_id->toBe($teammates->client_id)->revoked->toBeTrue()
        ->and(RefreshToken::query()->where('revoked', false)->count())->toBe(0);
});
