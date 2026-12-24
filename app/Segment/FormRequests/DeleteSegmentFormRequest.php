<?php

declare(strict_types=1);

namespace App\Segment\FormRequests;

use App\Segment\Actions\DeleteSegment;
use App\Segment\Actions\FindSegment;
use App\Segment\Exceptions\CouldNotFindSegment;
use App\Segment\Segment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Deletes a segment. The people it matched are untouched. Anyone in the
 * team may.
 */
final class DeleteSegmentFormRequest extends FormRequest
{
    public Segment $segment;

    public function __construct()
    {
        parent::__construct();

        $this->segment = Segment::new();
    }

    /**
     * @throws CouldNotFindSegment
     */
    public function authorize(): bool
    {
        $this->segment = FindSegment::byIdForTeam((string) $this->route('segment'), $this->user()?->current_team_id);

        if ($this->segment->isNull()) {
            throw CouldNotFindSegment::notFound();
        }

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [];
    }

    public function process(): RedirectResponse
    {
        DeleteSegment::fromSegment($this->segment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name deleted.', ['name' => $this->segment->getName()->toString()])]);

        return to_route('segments.index');
    }
}
