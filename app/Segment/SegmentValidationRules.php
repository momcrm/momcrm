<?php

declare(strict_types=1);

namespace App\Segment;

use App\Segment\Properties\Filters;
use App\Segment\Properties\Name;
use App\Shared\Table;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * What a segment's name and filters are checked against, when it is saved
 * and when it is changed.
 */
final class SegmentValidationRules
{
    /**
     * A name no other of the team's segments has.
     *
     * @return array<int, mixed>
     */
    public static function name(FormRequest $request, string $teamId, ?string $exceptId = null): array
    {
        return [
            ...Name::getValidationRulesForCreate($request),
            Rule::unique(Table::Segments->value, Name::getDatabaseTableColumnName())->where('team_id', $teamId)->ignore($exceptId),
        ];
    }

    /**
     * The list's filters as its query string has them. What they hold is
     * not checked here: the list drops whatever makes no sense to it.
     *
     * @return array<int, mixed>
     */
    public static function filters(): array
    {
        return ['present', 'array'];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            Name::getNameForValidation().'.unique' => __('There is already a segment with this name.'),
            Filters::getNameForValidation().'.array' => __('The filters could not be read.'),
        ];
    }
}
