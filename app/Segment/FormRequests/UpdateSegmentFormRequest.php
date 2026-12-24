<?php

declare(strict_types=1);

namespace App\Segment\FormRequests;

use App\Segment\Actions\FindSegment;
use App\Segment\Actions\UpdateSegment;
use App\Segment\Exceptions\CouldNotFindSegment;
use App\Segment\Properties\Filters;
use App\Segment\Properties\Name;
use App\Segment\Segment;
use App\Segment\SegmentAudience;
use App\Segment\SegmentValidationRules;
use App\Shared\Types;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Renames a segment, or replaces its filters with those its list has on
 * now. What is left out stays as it is. Anyone in the team may.
 */
final class UpdateSegmentFormRequest extends FormRequest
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
        return [
            Name::getNameForValidation() => [
                'sometimes',
                ...SegmentValidationRules::name($this, $this->segment->getTeamId()->toString(), $this->segment->getId()->toString()),
            ],
            Filters::getNameForValidation() => ['sometimes', ...SegmentValidationRules::filters()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return SegmentValidationRules::messages();
    }

    public function process(): RedirectResponse
    {
        $validated = $this->validated();

        if (array_key_exists(Name::getNameForValidation(), $validated)) {
            $this->segment->setName($validated[Name::getNameForValidation()]);
        }

        if (array_key_exists(Filters::getNameForValidation(), $validated)) {
            $this->segment->setFilters(SegmentAudience::filters(
                $this->segment->getTeamId()->toString(),
                $this->segment->getTarget()->toEnum(),
                Types::stringKeyed($validated[Filters::getNameForValidation()]),
            ));
        }

        $segment = UpdateSegment::fromSegment($this->segment);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment saved: :name', ['name' => $segment->getName()->toString()])]);

        return back();
    }

    protected function prepareForValidation(): void
    {
        if ($this->has(Name::getNameForValidation())) {
            $this->merge([Name::getNameForValidation() => $this->string(Name::getNameForValidation())->trim()->toString()]);
        }
    }
}
