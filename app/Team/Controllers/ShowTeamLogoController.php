<?php

declare(strict_types=1);

namespace App\Team\Controllers;

use App\Attachment\Actions\CreateAttachment;
use App\Team\Actions\FindTeam;
use App\Team\TeamLogo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * A team's logo, for the emails it sends. Whoever got one can load it, as
 * their mail program is not signed in. It is always the logo the team has
 * now, so emails sent before it changed show the new one.
 */
final class ShowTeamLogoController
{
    public function __invoke(string $team): StreamedResponse
    {
        $path = FindTeam::byId($team)->getLogoPath()->toNullableString();
        $mimeType = TeamLogo::MIME_TYPES[pathinfo((string) $path, PATHINFO_EXTENSION)] ?? null;

        if ($path === null || $mimeType === null || ! Storage::disk(CreateAttachment::disk())->exists($path)) {
            throw new NotFoundHttpException;
        }

        return Storage::disk(CreateAttachment::disk())->response($path, basename($path), [
            'Content-Type' => $mimeType,
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}
