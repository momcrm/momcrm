<?php

declare(strict_types=1);

use App\User\UserEloquentModel;

it('finds nothing for an id that is not a UUID', function (string $id): void {
    UserEloquentModel::factory()->create();

    expect(UserEloquentModel::query()->where('id', $id)->exists())->toBeFalse()
        ->and(UserEloquentModel::query()->where('users.current_team_id', $id)->exists())->toBeFalse()
        ->and(UserEloquentModel::query()->whereIn('id', [$id])->exists())->toBeFalse();
})->with([
    'no id' => [''],
    'a word' => ['printer'],
    'a number' => ['42'],
]);

it('finds every record when asked for those without an id that is not a UUID', function (): void {
    $user = UserEloquentModel::factory()->create();

    expect(UserEloquentModel::query()->where('id', '!=', '')->pluck('id')->all())->toBe([$user->id])
        ->and(UserEloquentModel::query()->whereNotIn('id', ['', 'printer'])->pluck('id')->all())->toBe([$user->id]);
});

it('still finds the records named among ids that are not UUIDs', function (): void {
    $user = UserEloquentModel::factory()->create();
    $other = UserEloquentModel::factory()->create();

    expect(UserEloquentModel::query()->whereIn('id', ['', $user->id])->pluck('id')->all())->toBe([$user->id])
        ->and(UserEloquentModel::query()->whereNotIn('id', ['', $user->id])->pluck('id')->all())->toBe([$other->id])
        ->and(UserEloquentModel::query()->where('id', $user->id)->pluck('id')->all())->toBe([$user->id]);
});
