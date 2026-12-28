<?php

declare(strict_types=1);

use App\Team\Team;
use App\Team\TeamEloquentModel;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

use function Pest\Laravel\get;

it("shows a team's logo to someone who is not signed in", function (): void {
    Storage::fake('local');
    $team = TeamEloquentModel::factory()->create();
    $team->update(['logo_path' => "team-logos/{$team->id}/one.png"]);
    Storage::disk('local')->put("team-logos/{$team->id}/one.png", 'the picture');

    $response = get((string) Team::fromEloquentModel($team)->getLogoUrl())->assertOk();

    expect($response->streamedContent())->toBe('the picture')
        ->and($response->headers->get('Content-Type'))->toBe('image/png')
        ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff')
        ->and($response->headers->get('Cache-Control'))->toContain('public');
});

it('is not found for a team without a logo, or no team at all', function (): void {
    Storage::fake('local');

    get(route('team-logos.show', TeamEloquentModel::factory()->create()->id))->assertNotFound();
    get(route('team-logos.show', (string) Str::uuid()))->assertNotFound();
});
