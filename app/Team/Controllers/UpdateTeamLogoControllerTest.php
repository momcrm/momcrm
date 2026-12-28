<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Activity\ActivityTypeEnum;
use App\Team\TeamEloquentModel;
use App\TeamUser\Actions\CreateTeamUser;
use App\TeamUser\TeamRoleEnum;
use App\User\UserEloquentModel;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

beforeEach(fn () => Storage::fake('local'));

it('gives the team a logo, in place of the one it had', function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $team = TeamEloquentModel::query()->findOrFail($user->current_team_id);

    actingAs($user)
        ->post(route('team.logo.update'), ['logo' => UploadedFile::fake()->image('logo.png', 400, 100)])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('team.edit'));

    $first = (string) $team->refresh()->logo_path;
    expect($first)->toStartWith("team-logos/{$team->id}/")->toEndWith('.png');
    Storage::disk('local')->assertExists($first);

    actingAs($user)
        ->post(route('team.logo.update'), ['logo' => UploadedFile::fake()->image('logo.jpg', 200, 200)])
        ->assertSessionHasNoErrors();

    $second = (string) $team->refresh()->logo_path;
    expect($second)->toEndWith('.jpg')
        ->and(ActivityEloquentModel::query()->where('type', ActivityTypeEnum::TeamLogoChanged->value)->count())->toBe(2);
    Storage::disk('local')->assertExists($second);
    Storage::disk('local')->assertMissing($first);
});

it('refuses what mail programs cannot show', function (UploadedFile $file, string $message): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();

    actingAs($user)
        ->post(route('team.logo.update'), ['logo' => $file])
        ->assertSessionHasErrors(['logo' => $message]);

    expect(TeamEloquentModel::query()->findOrFail($user->current_team_id)->logo_path)->toBeNull();
})->with([
    'an SVG' => [fn () => UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="100" height="100"/>'), 'Upload a PNG or JPG picture.'],
    'a page named as a picture' => [function (): UploadedFile {
        // Not a fake one: those go by the name for their type.
        $path = (string) tempnam(sys_get_temp_dir(), 'logo');
        file_put_contents($path, '<html><script>x()</script></html>');

        return new UploadedFile($path, 'logo.png', 'image/png', test: true);
    }, 'Upload a PNG or JPG picture.'],
    'a big file' => [fn () => UploadedFile::fake()->image('logo.png', 100, 100)->size(1025), 'The logo can be up to 1 MB.'],
    'a tiny picture' => [fn () => UploadedFile::fake()->image('logo.png', 20, 20), 'The logo must be between 56 and 4000 pixels wide and high.'],
    'a banner' => [fn () => UploadedFile::fake()->image('logo.png', 600, 100), 'Use a logo at most 5 times as wide as it is high, and no more than twice as high as it is wide.'],
]);

it('forbids members who do not own the team from changing its logo', function (): void {
    $team = TeamEloquentModel::factory()->create();
    $admin = UserEloquentModel::factory()->create(['current_team_id' => $team->id]);
    CreateTeamUser::fromIds(teamId: $team->id, userId: $admin->id, role: TeamRoleEnum::Admin);

    actingAs($admin)
        ->post(route('team.logo.update'), ['logo' => UploadedFile::fake()->image('logo.png', 100, 100)])
        ->assertForbidden();

    expect($team->refresh()->logo_path)->toBeNull();
});
