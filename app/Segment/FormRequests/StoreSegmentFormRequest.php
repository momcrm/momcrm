<?php

declare(strict_types=1);

namespace App\Segment\FormRequests;

use App\Segment\Actions\CreateSegment;
use App\Segment\Properties\Filters;
use App\Segment\Properties\Name;
use App\Segment\Properties\Target;
use App\Segment\Segment;
use App\Segment\SegmentAudience;
use App\Segment\SegmentTargetEnum;
use App\Segment\SegmentValidationRules;
use App\Shared\Types;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Saves the filters a list has on as a segment of the team's. Anyone in the
 * team may.
 */
final class StoreSegmentFormRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->current_team_id !== null;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Name::getNameForValidation() => SegmentValidationRules::name($this, (string) $this->user()?->current_team_id),
            Target::getNameForValidation() => Target::getValidationRulesForCreate($this),
            Filters::getNameForValidation() => SegmentValidationRules::filters(),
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
        $teamId = (string) $this->user()?->current_team_id;
        $target = SegmentTargetEnum::from($this->string(Target::getNameForValidation())->toString());

        $segment = CreateSegment::fromSegment(
            Segment::new()
                ->setTeamId($teamId)
                ->setName($this->string(Name::getNameForValidation())->toString())
                ->setTarget($target)
                ->setFilters(SegmentAudience::filters($teamId, $target, Types::stringKeyed($this->validated()[Filters::getNameForValidation()] ?? [])))
                ->setCreatedBy($this->user()?->id),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Segment saved: :name', ['name' => $segment->getName()->toString()])]);

        return back();
    }

    protected function prepareForValidation(): void
    {
        $this->merge([Name::getNameForValidation() => $this->string(Name::getNameForValidation())->trim()->toString()]);
    }
}
