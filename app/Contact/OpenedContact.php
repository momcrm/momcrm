<?php

declare(strict_types=1);

namespace App\Contact;

use App\AccessRule\AccessResourceEnum;
use App\AccessRule\Engine\AccessAbilities;
use App\Customer\Actions\FindCustomer;
use App\CustomField\Actions\FindLinkedRecords;
use App\CustomField\CustomFieldRelationEnum;
use App\CustomField\CustomFieldRelationLabels;
use App\CustomField\CustomFieldTargetEnum;
use App\Deal\Actions\FindDeal;
use App\Deal\Deal;
use App\Deal\DealListPage;
use App\EmailPreference\Actions\FindEmailPreference;
use App\EmailScore\Actions\FindEmailScore;
use App\Team\Actions\FindTeam;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * What a page sends for a contact open in its sheet, whether that sheet sits
 * on the Contacts page or on the contact's company.
 */
final class OpenedContact
{
    /**
     * The contact, their company, their deals, what they said about marketing
     * emails, their email score, what links to them and what may be done with them, with the labels of their record-link custom fields.
     *
     * @return array{opened: array<string, mixed>, customFieldLabels: array<string, string>}
     */
    public static function props(Request $request, Contact $contact): array
    {
        $teamId = $contact->getTeamId()->toString();
        $customer = FindCustomer::byIdForTeam($contact->getCustomerId()->toString(), $teamId);
        $deals = FindDeal::forContact($contact->getId()->toString(), $teamId)->values()->all();

        return [
            'opened' => [
                'contact' => $contact->toSummary(),
                'customer' => [
                    'id' => $customer->getId()->toString(),
                    'name' => $customer->getName()->toString(),
                ],
                'can' => AccessAbilities::for($request->user(), AccessResourceEnum::Contact, $contact),
                'emailPreference' => FindEmailPreference::forAddress($teamId, $contact->getEmail()->toNullableString())->toSummary(),
                'emailScore' => FindEmailScore::forAddress($teamId, $contact->getEmail()->toNullableString()),
                'canViewInPortal' => Gate::allows('viewPortalAsContact', FindTeam::byId($teamId)),
                'customers' => FindCustomer::optionsForTeam($teamId),
                'deals' => array_map(
                    fn (Deal $deal): array => DealListPage::listItem($deal, FindDeal::partyNamesForTeam($teamId, $deals)),
                    $deals,
                ),
                'linkedRecords' => FindLinkedRecords::to($teamId, (string) $request->user()?->id, CustomFieldRelationEnum::Contact, $contact->getId()->toString()),
                'dates' => [
                    'created_at' => $contact->getCreatedAt()->toNullableISOString(),
                    'updated_at' => $contact->getUpdatedAt()->toNullableISOString(),
                ],
            ],
            'customFieldLabels' => CustomFieldRelationLabels::for($teamId, CustomFieldTargetEnum::Contact, $contact->getCustomFields()->toValues()),
        ];
    }
}
