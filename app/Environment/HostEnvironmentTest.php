<?php

declare(strict_types=1);

use App\Environment\EnvironmentFile;
use App\Environment\HostEnvironment;
use App\Environment\Hosts\CoolifyVariables;
use App\Environment\Hosts\RailwayVariables;
use App\UpdateConnection\UpdateConnectionEloquentModel;

function withoutEnvironmentFile(): EnvironmentFile
{
    $file = temporaryEnvironmentFile('');
    unlink($file->path);

    return $file;
}

it('edits the .env whenever there is one, even with a host connected', function (): void {
    $file = temporaryEnvironmentFile("APP_NAME=MomCRM\n");
    UpdateConnectionEloquentModel::factory()->coolify()->create();

    expect(HostEnvironment::store($file))->toBe($file);
});

it('edits the variables on Coolify when there is no .env', function (): void {
    UpdateConnectionEloquentModel::factory()->coolify()->create();

    expect(HostEnvironment::store(withoutEnvironmentFile())->source())->toBe(['kind' => 'coolify', 'name' => 'momcrm'])
        ->and(HostEnvironment::store(withoutEnvironmentFile()))->toBeInstanceOf(CoolifyVariables::class);
});

it('edits the variables on Railway only once it knows which service MomCRM runs as', function (): void {
    UpdateConnectionEloquentModel::factory()->create();
    $file = withoutEnvironmentFile();

    expect(HostEnvironment::store($file))->toBe($file);

    config()->set('app.railway_service_id', 'service-0');

    expect(HostEnvironment::store($file))->toBeInstanceOf(RailwayVariables::class)
        ->and(HostEnvironment::connectable())->toBe('railway');
});

it('keeps to the missing .env when no host is connected', function (): void {
    $file = withoutEnvironmentFile();

    expect(HostEnvironment::store($file))->toBe($file)
        ->and(HostEnvironment::connectable())->toBe('coolify');
});
