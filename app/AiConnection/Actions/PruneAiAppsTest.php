<?php

declare(strict_types=1);

use App\AiConnection\AiConnectionEloquentModel;
use Laravel\Passport\Client;

use function Pest\Laravel\artisan;
use function Pest\Laravel\travel;

it('forgets the apps nobody has connected for a month', function (): void {
    $connected = AiConnectionEloquentModel::factory()->create()->client_id;
    $old = Client::factory()->asPublic()->create()->getKey();
    travel(31)->days();
    $new = Client::factory()->asPublic()->create()->getKey();

    artisan('ai-apps:prune')->assertSuccessful();

    expect(Client::query()->pluck('id')->all())->toEqualCanonicalizing([$connected, $new])->not->toContain($old);
});
