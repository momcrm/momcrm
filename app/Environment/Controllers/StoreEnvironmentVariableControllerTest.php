<?php

declare(strict_types=1);

use App\Activity\ActivityEloquentModel;
use App\Environment\EnvironmentVariables;
use App\User\UserEloquentModel;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\withSession;

beforeEach(function (): void {
    withSession(confirmedIdentity());
});

it('appends a variable, which then waits to be applied', function (): void {
    $file = temporaryEnvironmentFile("MAIL_HOST=smtp.example.com\n");

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.variables.store'), ['key' => 'MAIL_FROM_NAME', 'value' => 'MomCRM Staff'])
        ->assertRedirectToRoute('environment.edit')
        ->assertInertiaFlash('toast', ['type' => 'success', 'message' => 'MAIL_FROM_NAME added. Apply the environment for it to take effect.']);

    expect(file_get_contents($file->path))->toBe("MAIL_HOST=smtp.example.com\nMAIL_FROM_NAME=\"MomCRM Staff\"\n")
        ->and(EnvironmentVariables::hasPendingChanges())->toBeTrue();
});

it('refuses a badly formed, existing or locked key', function (string $key): void {
    $file = temporaryEnvironmentFile("APP_KEY=base64:secret\nMAIL_HOST=smtp.example.com\n");

    actingAs(UserEloquentModel::factory()->platformAdmin()->create())
        ->post(route('environment.variables.store'), ['key' => $key, 'value' => 'x'])
        ->assertSessionHasErrors('key');

    expect(file_get_contents($file->path))->toBe("APP_KEY=base64:secret\nMAIL_HOST=smtp.example.com\n");
})->with(['lower-case', 'MAIL_HOST', 'APP_KEY', 'APP_PREVIOUS_KEYS']);

it('forbids anyone who is not a platform admin', function (): void {
    $file = temporaryEnvironmentFile("MAIL_HOST=smtp.example.com\n");

    actingAs(UserEloquentModel::factory()->withPersonalTeam()->create())
        ->post(route('environment.variables.store'), ['key' => 'NEW_KEY', 'value' => 'x'])
        ->assertForbidden();

    expect($file->has('NEW_KEY'))->toBeFalse();
});

it('records who added the variable, without its value', function (): void {
    temporaryEnvironmentFile("MAIL_HOST=smtp.example.com\n");
    $admin = UserEloquentModel::factory()->platformAdmin()->create();

    actingAs($admin)->post(route('environment.variables.store'), ['key' => 'MAIL_FROM_NAME', 'value' => 'MomCRM Staff']);

    $activity = ActivityEloquentModel::query()->where('type', 'environment_variable_added')->sole();

    expect($activity->user_id)->toBe($admin->id)
        ->and($activity->team_id)->toBeNull()
        ->and($activity->details)->toEqual(['fields' => ['MAIL_FROM_NAME']]);
});
