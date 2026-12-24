<?php

declare(strict_types=1);

namespace App\Segment\Controllers;

use App\Segment\Actions\FindSegment;
use App\Segment\Exceptions\CouldNotFindSegment;
use App\Segment\SegmentAudience;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Opens a segment: its list, with its filters on.
 */
final class ShowSegmentController
{
    /**
     * @throws CouldNotFindSegment
     */
    public function __invoke(Request $request, string $segment): RedirectResponse
    {
        $found = FindSegment::byIdForTeam($segment, $request->user()?->current_team_id);

        if ($found->isNull()) {
            throw CouldNotFindSegment::notFound();
        }

        return redirect()->to(SegmentAudience::url($found));
    }
}
