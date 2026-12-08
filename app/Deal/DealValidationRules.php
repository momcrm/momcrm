<?php

declare(strict_types=1);

namespace App\Deal;

use App\Choice\Actions\FindChoice;
use App\Choice\ChoiceListEnum;
use App\Deal\Properties\AmountInCents;
use App\Deal\Properties\ContactId;
use App\Deal\Properties\Currency;
use App\Deal\Properties\CustomerId;
use App\Deal\Properties\ExpectedCloseOn;
use App\Deal\Properties\LostNotes;
use App\Deal\Properties\LostReasonId;
use App\Deal\Properties\Name;
use App\Deal\Properties\OwnerId;
use App\Deal\Properties\Probability;
use App\Deal\Properties\SourceId;
use App\Deal\Properties\StatusId;
use App\Shared\Table;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Rules shared by the ways a deal is added and changed. Its company and
 * contact must be the team's; its status, source and lost reason among the
 * team's, live or the one it has; and its owner one of the team's members.
 * Deals share lead sources and lost reasons with leads.
 */
final class DealValidationRules
{
    /**
     * @return array<string, array<array-key, mixed>>
     */
    public static function fields(FormRequest $request, string $teamId, ?Deal $deal = null): array
    {
        return [
            Name::getNameForValidation() => Name::getValidationRulesForCreate($request),
            CustomerId::getNameForValidation() => [
                ...CustomerId::getValidationRulesForCreate($request),
                Rule::exists(Table::Customers->value, 'id')->where('team_id', $teamId),
            ],
            ContactId::getNameForValidation() => [
                ...ContactId::getValidationRulesForCreate($request),
                Rule::exists(Table::Contacts->value, 'id')->where('team_id', $teamId),
            ],
            AmountInCents::getNameForValidation() => AmountInCents::getValidationRulesForCreate($request),
            Currency::getNameForValidation() => Currency::getValidationRulesForCreate($request),
            Probability::getNameForValidation() => Probability::getValidationRulesForCreate($request),
            ExpectedCloseOn::getNameForValidation() => ExpectedCloseOn::getValidationRulesForCreate($request),
            StatusId::getNameForValidation() => [
                ...StatusId::getValidationRulesForCreate($request),
                self::choice($teamId, ChoiceListEnum::DealStatus, $deal?->getStatusId()->toNullableString()),
            ],
            SourceId::getNameForValidation() => [
                ...SourceId::getValidationRulesForCreate($request),
                self::choice($teamId, ChoiceListEnum::LeadSource, $deal?->getSourceId()->toNullableString()),
            ],
            LostReasonId::getNameForValidation() => [
                ...LostReasonId::getValidationRulesForCreate($request),
                self::choice($teamId, ChoiceListEnum::LostReason, $deal?->getLostReasonId()->toNullableString()),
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
            Name::getNameForValidation().'.required' => __('Give the deal a name.'),
            CustomerId::getNameForValidation().'.exists' => __("Choose one of your team's companies."),
            ContactId::getNameForValidation().'.exists' => __("Choose one of your team's contacts."),
            StatusId::getNameForValidation().'.exists' => __("Choose one of your team's deal statuses."),
            SourceId::getNameForValidation().'.exists' => __("Choose one of your team's lead sources."),
            LostReasonId::getNameForValidation().'.exists' => __("Choose one of your team's lost reasons."),
            OwnerId::getNameForValidation().'.exists' => __('Choose someone in your team.'),
            Probability::getNameForValidation().'.max' => __('A probability is at most 100%.'),
        ];
    }

    /**
     * A deal in a lost status needs a reason, and the reason "Other" needs
     * notes too. `$values` are the deal's fields as they will be saved.
     *
     * @param  array<string, mixed>  $values
     */
    public static function checkLostReason(Validator $validator, string $teamId, array $values): void
    {
        $status = FindChoice::byIdForTeam(is_string($values[StatusId::getNameForValidation()] ?? null) ? $values[StatusId::getNameForValidation()] : null, $teamId);

        if (! $status->hasCategory(DealStatusCategoryEnum::Lost)) {
            return;
        }

        $reasonId = $values[LostReasonId::getNameForValidation()] ?? null;
        $reason = FindChoice::byIdForTeam(is_string($reasonId) ? $reasonId : null, $teamId);
        $notes = $values[LostNotes::getNameForValidation()] ?? null;

        if ($reason->isNull()) {
            $validator->errors()->add(LostReasonId::getNameForValidation(), __('Choose why the deal was lost.'));
        } elseif ($reason->getName()->toString() === 'Other' && trim(is_string($notes) ? $notes : '') === '') {
            $validator->errors()->add(LostNotes::getNameForValidation(), __('Say why the deal was lost.'));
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
