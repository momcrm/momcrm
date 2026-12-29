<?php

declare(strict_types=1);

use App\Invoice\InvoiceEloquentModel;
use App\Team\Team;
use App\Team\TeamEloquentModel;
use App\Team\TeamLogo;
use App\User\UserEloquentModel;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\actingAs;

/**
 * A see-through PNG with a dark square in its top left corner.
 */
function seeThroughLogo(int $width, int $height): string
{
    $picture = imagecreatetruecolor($width, $height);
    imagesavealpha($picture, true);
    imagefill($picture, 0, 0, (int) imagecolorallocatealpha($picture, 0, 0, 0, 127));
    imagefilledrectangle($picture, 0, 0, intdiv($width, 4), intdiv($height, 4), (int) imagecolorallocate($picture, 20, 20, 20));
    ob_start();
    imagepng($picture);

    return (string) ob_get_clean();
}

function teamWithLogo(TeamEloquentModel $team, string $contents): Team
{
    $team->update(['logo_path' => "team-logos/{$team->id}/one.png"]);
    Storage::disk('local')->put("team-logos/{$team->id}/one.png", $contents);

    return Team::fromEloquentModel($team);
}

beforeEach(fn () => Storage::fake('local'));

it('makes a logo small and puts it on white for a PDF', function (): void {
    $address = (string) TeamLogo::forPdf(teamWithLogo(TeamEloquentModel::factory()->create(), seeThroughLogo(1000, 500)));

    expect($address)->toStartWith('data:image/png;base64,');

    $picture = imagecreatefromstring((string) base64_decode(substr($address, 22), true));
    assert($picture !== false);

    expect([imagesx($picture), imagesy($picture)])->toBe([352, 176])
        ->and(imagecolorsforindex($picture, (int) imagecolorat($picture, 5, 5)))->toMatchArray(['red' => 20, 'alpha' => 0])
        ->and(imagecolorsforindex($picture, (int) imagecolorat($picture, 340, 170)))->toMatchArray(['red' => 255, 'green' => 255, 'blue' => 255, 'alpha' => 0]);
});

it('does not enlarge a small logo', function (): void {
    $address = (string) TeamLogo::forPdf(teamWithLogo(TeamEloquentModel::factory()->create(), seeThroughLogo(60, 60)));

    expect(getimagesizefromstring((string) base64_decode(substr($address, 22), true)))->toMatchArray([60, 60]);
});

it('leaves the logo out of a PDF when there is none, its file is gone or it cannot be read', function (): void {
    $gone = TeamEloquentModel::factory()->create();
    $gone->update(['logo_path' => "team-logos/{$gone->id}/gone.png"]);

    expect(TeamLogo::forPdf(Team::fromEloquentModel(TeamEloquentModel::factory()->create())))->toBeNull()
        ->and(TeamLogo::forPdf(Team::fromEloquentModel($gone)))->toBeNull()
        ->and(TeamLogo::forPdf(teamWithLogo(TeamEloquentModel::factory()->create(), 'not a picture')))->toBeNull();
});

it("shows the team's logo on an invoice's PDF", function (): void {
    $user = UserEloquentModel::factory()->withPersonalTeam()->create();
    $invoice = InvoiceEloquentModel::factory()->create(['team_id' => $user->current_team_id]);

    $without = (string) actingAs($user)->get(route('invoices.pdf', $invoice->id))->assertOk()->getContent();
    teamWithLogo(TeamEloquentModel::query()->findOrFail($user->current_team_id), seeThroughLogo(400, 200));
    $with = (string) actingAs($user)->get(route('invoices.pdf', $invoice->id))->assertOk()->getContent();

    expect($without)->not->toContain('/Subtype /Image')
        ->and($with)->toContain('/Subtype /Image');
});

it('leaves out a logo there is not the memory to open', function (): void {
    $team = teamWithLogo(TeamEloquentModel::factory()->create(), seeThroughLogo(4000, 4000));
    $limit = (string) ini_get('memory_limit');

    try {
        ini_set('memory_limit', (string) (memory_get_usage(true) + 100 * 1024 * 1024));

        expect(TeamLogo::forPdf($team))->toBeNull();
    } finally {
        ini_set('memory_limit', $limit);
    }
});
