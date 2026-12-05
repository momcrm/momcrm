<?php

declare(strict_types=1);

namespace App\Contact;

use App\Choice\ChoiceListEnum;
use App\Contact\Properties\ContactRoleId;
use App\Contact\Properties\CustomerId;
use App\Contact\Properties\Email;
use App\Contact\Properties\FirstName;
use App\Contact\Properties\IsPrimary;
use App\Contact\Properties\LastName;
use App\Contact\Properties\MobilePhone;
use App\Contact\Properties\PortalAccess;
use App\Contact\Properties\Position;
use App\Contact\Properties\ReceivesInvoices;
use App\Contact\Properties\WorkPhone;
use App\Shared\Table;
use Illuminate\Database\Query\Builder;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Rules shared by the ways a contact is added and changed. Its portal role
 * must be one of the team's contact roles, live or the one it has.
 */
final class ContactValidationRules
{
    /**
     * The rules for a contact's own fields when it is changed, by the edit
     * form or a cell of the contacts table: its company must be one of the
     * team's.
     *
     * @return array<string, array<array-key, mixed>>
     */
    public static function forUpdate(FormRequest $request, string $teamId, Contact $contact): array
    {
        return [
            CustomerId::getNameForValidation() => [
                ...CustomerId::getValidationRulesForUpdate($request),
                Rule::exists(Table::Customers->value, 'id')->where('team_id', $teamId),
            ],
            FirstName::getNameForValidation() => FirstName::getValidationRulesForUpdate($request),
            LastName::getNameForValidation() => LastName::getValidationRulesForUpdate($request),
            Email::getNameForValidation() => Email::getValidationRulesForUpdate($request),
            Position::getNameForValidation() => Position::getValidationRulesForUpdate($request),
            WorkPhone::getNameForValidation() => WorkPhone::getValidationRulesForUpdate($request),
            MobilePhone::getNameForValidation() => MobilePhone::getValidationRulesForUpdate($request),
            IsPrimary::getNameForValidation() => IsPrimary::getValidationRulesForUpdate($request),
            ReceivesInvoices::getNameForValidation() => ReceivesInvoices::getValidationRulesForUpdate($request),
            ...self::portal($request, $teamId, $contact->getContactRoleId()->toNullableString()),
        ];
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public static function portal(FormRequest $request, string $teamId, ?string $currentRoleId = null): array
    {
        return [
            ContactRoleId::getNameForValidation() => [
                ...ContactRoleId::getValidationRulesForCreate($request),
                Rule::exists(Table::Choices->value, 'id')
                    ->where('team_id', $teamId)
                    ->where('list', ChoiceListEnum::ContactRole->value)
                    ->where(fn (Builder $query) => $query->whereNull('archived_at')->orWhere('id', $currentRoleId)),
            ],
            PortalAccess::getNameForValidation() => PortalAccess::getValidationRulesForCreate($request),
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function messages(): array
    {
        return [
            CustomerId::getNameForValidation().'.required' => __('Choose the company this contact works for.'),
            CustomerId::getNameForValidation().'.exists' => __('Choose the company this contact works for.'),
            ContactRoleId::getNameForValidation().'.exists' => __("Choose one of your team's contact roles."),
        ];
    }
}
