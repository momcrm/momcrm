<?php

declare(strict_types=1);

namespace App\Lead;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Lead\Properties\AnnualRevenueInCents;
use App\Lead\Properties\Email;
use App\Lead\Properties\Employees;
use App\Lead\Properties\FirstName;
use App\Lead\Properties\Industry;
use App\Lead\Properties\JobTitle;
use App\Lead\Properties\LastName;
use App\Lead\Properties\LostNotes;
use App\Lead\Properties\LostReasonId;
use App\Lead\Properties\MobilePhone;
use App\Lead\Properties\Organization;
use App\Lead\Properties\OwnerId;
use App\Lead\Properties\Phone;
use App\Lead\Properties\SourceId;
use App\Lead\Properties\StatusId;
use App\Lead\Properties\Website;
use App\Shared\Table;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Rules shared by the ways a lead is added and changed. Its status, source
 * and lost reason must be among the team's, live or the one it has, and
 * its owner one of the team's members.
 */
final class LeadValidationRules
{
    /**
     * @return array<string, array<array-key, mixed>>
     */
    public static function fields(FormRequest $request, string $teamId, ?Lead $lead = null): array
    {
        return [
            FirstName::getNameForValidation() => FirstName::getValidationRulesForCreate($request),
            LastName::getNameForValidation() => LastName::getValidationRulesForCreate($request),
            Email::getNameForValidation() => Email::getValidationRulesForCreate($request),
            MobilePhone::getNameForValidation() => MobilePhone::getValidationRulesForCreate($request),
            Phone::getNameForValidation() => Phone::getValidationRulesForCreate($request),
            JobTitle::getNameForValidation() => JobTitle::getValidationRulesForCreate($request),
            Organization::getNameForValidation() => Organization::getValidationRulesForCreate($request),
            Website::getNameForValidation() => Website::getValidationRulesForCreate($request),
            Employees::getNameForValidation() => Employees::getValidationRulesForCreate($request),
            AnnualRevenueInCents::getNameForValidation() => AnnualRevenueInCents::getValidationRulesForCreate($request),
            Industry::getNameForValidation() => Industry::getValidationRulesForCreate($request),
            StatusId::getNameForValidation() => [
                ...StatusId::getValidationRulesForCreate($request),
                self::choice($teamId, ChoiceListEnum::LeadStatus, $lead?->getStatusId()->toNullableString()),
            ],
            SourceId::getNameForValidation() => [
                ...SourceId::getValidationRulesForCreate($request),
                self::choice($teamId, ChoiceListEnum::LeadSource, $lead?->getSourceId()->toNullableString()),
            ],
            LostReasonId::getNameForValidation() => [
                ...LostReasonId::getValidationRulesForCreate($request),
                self::choice($teamId, ChoiceListEnum::LostReason, $lead?->getLostReasonId()->toNullableString()),
            ],
            LostNotes::getNameForValidation() => LostNotes::getValidationRulesForCreate($request),
            OwnerId::getNameForValidation() => [
                ...OwnerId::getValidationRulesForCreate($request),
                Rule::exists(Table::TeamUser->value, 'user_id')->where('team_id', $teamId),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            FirstName::getNameForValidation().'.required_without' => __('Give the lead a first name or an organisation.'),
            StatusId::getNameForValidation().'.exists' => __("Choose one of your team's lead statuses."),
            SourceId::getNameForValidation().'.exists' => __("Choose one of your team's lead sources."),
            LostReasonId::getNameForValidation().'.exists' => __("Choose one of your team's lost reasons."),
            OwnerId::getNameForValidation().'.exists' => __('Choose someone in your team.'),
            Website::getNameForValidation().'.url' => __('Enter the full website address, starting with https://.'),
        ];
    }

    /**
     * A lead in a lost status needs a reason, and the reason "Other" needs
     * notes too. `$values` are the lead's fields as they will be saved.
     *
     * @param  array<string, mixed>  $values
     */
    public static function checkLostReason(Validator $validator, string $teamId, array $values): void
    {
        $status = FindChoice::byIdForTeam(is_string($values[StatusId::getNameForValidation()] ?? null) ? $values[StatusId::getNameForValidation()] : null, $teamId);

        if (! $status->hasCategory(LeadStatusCategoryEnum::Lost)) {
            return;
        }

        $reasonId = $values[LostReasonId::getNameForValidation()] ?? null;
        $reason = FindChoice::byIdForTeam(is_string($reasonId) ? $reasonId : null, $teamId);

        if ($reason->isNull()) {
            $validator->errors()->add(LostReasonId::getNameForValidation(), __('Choose why the lead was lost.'));
        } elseif ($reason->getName()->toString() === 'Other' && trim((string) (is_string($values[LostNotes::getNameForValidation()] ?? null) ? $values[LostNotes::getNameForValidation()] : '')) === '') {
            $validator->errors()->add(LostNotes::getNameForValidation(), __('Say why the lead was lost.'));
        }
    }

    private static function choice(string $teamId, ChoiceListEnum $list, ?string $currentId): mixed
    {
        return Rule::exists(Table::Choices->value, 'id')
            ->where('team_id', $teamId)
            ->where('list', $list->value)
            ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('id', $currentId));
    }
}
