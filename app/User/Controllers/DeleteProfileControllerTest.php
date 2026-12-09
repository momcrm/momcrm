<?php

declare(strict_types=1);

use App\Activity\Actions\RecordActivity;
use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\AuditLog\AuditLogEloquentModel;
use App\EmailCode\Actions\VerifyEmailCode;
use App\EmailCode\EmailCodeEloquentModel;
use App\EmailCode\EmailCodePurposeEnum;
use App\Shared\MorphMapKeyEnum;
use App\Team\BeforeTeamIsDeleted;
use App\Team\TeamEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertGuest;
use function Pest\Laravel\assertModelMissing;

it('deletes the account and logs the user out', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('home'));

    assertGuest();
    expect($user->fresh())->toBeNull();
});

it('deletes the teams the user owns', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $personalTeam = TeamEloquentModel::query()->findOrFail($user->current_team_id);

    actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    assertModelMissing($personalTeam);
});

it('requires the correct password to delete the account', function (): void {
    $user = UserEloquentModel::factory()->create();

    actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'wrong-password'])
        ->assertSessionHasErrors('password')
        ->assertRedirect(route('profile.edit'));

    expect($user->fresh())->not->toBeNull();
});

it('removes the users account activity and audit rows but keeps team history', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $sharedTeam = TeamEloquentModel::factory()->create();
    CreateTeamUser::fromIds(teamId: $sharedTeam->id, userId: $user->id);
    RecordActivity::for(type: ActivityTypeEnum::SignedIn, userId: $user->id);
    $teamActivity = RecordActivity::for(type: ActivityTypeEnum::TeamSwitched, userId: $user->id, teamId: $sharedTeam->id);

    actingAs($user)
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    expect(ActivityEloquentModel::query()->whereNull('team_id')->exists())->toBeFalse()
        ->and(AuditLogEloquentModel::query()->where('auditable_type', MorphMapKeyEnum::User->value)->where('auditable_id', $user->id)->exists())->toBeFalse()
        ->and(ActivityEloquentModel::query()->findOrFail($teamActivity->getId()->toString())->user_id)->toBeNull();
});

it('deletes a passwordless account once an emailed code confirms it', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test', 'password' => null]);
    EmailCodeEloquentModel::factory()->create(['email' => 'sam@acme.test', 'purpose' => EmailCodePurposeEnum::Confirm->value, 'code_hash' => VerifyEmailCode::hash('123456')]);

    actingAs($user)->withSession(emailCodeBrowser())->delete(route('profile.destroy'), ['code' => '123456'])->assertRedirect('/');

    expect(UserEloquentModel::query()->whereKey($user->id)->exists())->toBeFalse();
});

it('keeps a passwordless account when the code is wrong', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create(['email' => 'sam@acme.test', 'password' => null]);
    EmailCodeEloquentModel::factory()->create(['email' => 'sam@acme.test', 'purpose' => EmailCodePurposeEnum::Confirm->value, 'code_hash' => VerifyEmailCode::hash('123456')]);

    actingAs($user)
        ->withSession(emailCodeBrowser())
        ->delete(route('profile.destroy'), ['code' => '000000'])
        ->assertSessionHasErrors(['code' => "That code isn't right. Check the email and try again."]);

    expect($user->fresh())->not->toBeNull();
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
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertSessionHasNoErrors();

    Storage::disk('local')->assertMissing("attachments/{$ownTeamId}/quote.pdf");
    Storage::disk('local')->assertExists("attachments/{$sharedTeam->id}/invoice.pdf");
});

it('keeps the account and its teams, and says so, when what must happen to a team first fails', function (): void {
    app()->instance(BeforeTeamIsDeleted::class, new BeforeTeamIsDeleted()->using(fn () => throw new RuntimeException('Billing is down')));
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->from(route('profile.edit'))
        ->delete(route('profile.destroy'), ['password' => 'password'])
        ->assertRedirect(route('profile.edit'))
        ->assertInertiaFlash('toast', ['type' => 'error', 'message' => 'Your account could not be deleted just now, so nothing was removed. Try again in a moment.']);

    expect($user->fresh())->not->toBeNull()
        ->and(TeamEloquentModel::query()->find($user->current_team_id))->not->toBeNull();
});
