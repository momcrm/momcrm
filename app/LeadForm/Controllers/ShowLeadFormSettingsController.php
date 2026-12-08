<?php

declare(strict_types=1);

namespace App\LeadForm\Controllers;

use App\Choice\ChoiceAccess;
use App\LeadForm\Actions\FindLeadForm;
use App\LeadForm\FormRequests\SubmitLeadFormFormRequest;
use App\LeadForm\LeadForm;
use App\LeadForm\LeadFormFieldEnum;
use App\Team\Exceptions\CouldNotViewTeam;
use App\TeamUser\Actions\FindTeamMembers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings → Lead form: the team's public web form, what it asks for, who
 * its leads go to, and its address with a snippet for the team's website.
 * Owners and admins only.
 */
final class ShowLeadFormSettingsController
{
    /**
     * @throws CouldNotViewTeam
     */
    public function __invoke(Request $request): Response
    {
        ChoiceAccess::authorize($request);
        $teamId = ChoiceAccess::team($request)->getId()->toString();
        $form = FindLeadForm::forTeam($teamId);
        $token = $form->getToken()->toNullableString();

        return Inertia::render('settings/lead-form', [
            'form' => [
                'is_enabled' => $form->getIsEnabled()->toBoolean(),
                'fields' => (object) $form->getFields()->toShown(),
                'owner_id' => $form->getOwnerId()->toNullableString(),
                'thank_you_message' => $form->getThankYouMessage()->toNullableString(),
                'url' => $token === null ? null : route('lead-forms.show', $token),
            ],
            'defaultThankYou' => LeadForm::new()->thankYou(),
            'fieldOptions' => LeadFormFieldEnum::options(),
            'members' => FindTeamMembers::optionsForTeam($teamId),
            'honeypot' => SubmitLeadFormFormRequest::HONEYPOT,
        ]);
    }
}
