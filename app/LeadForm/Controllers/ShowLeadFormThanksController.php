<?php

declare(strict_types=1);

namespace App\LeadForm\Controllers;

use App\LeadForm\Exceptions\CouldNotFindLeadForm;
use App\LeadForm\FormRequests\SubmitLeadFormFormRequest;
use App\LeadForm\LeadFormPage;
use Inertia\Inertia;
use Inertia\Response;

/**
 * What someone reads once they have sent a team's lead form.
 */
final class ShowLeadFormThanksController
{
    /**
     * @throws CouldNotFindLeadForm
     */
    public function __invoke(string $token): Response
    {
        $form = LeadFormPage::form($token);

        return Inertia::render('forms/lead', [
            ...LeadFormPage::props($form),
            'token' => $token,
            'honeypot' => SubmitLeadFormFormRequest::HONEYPOT,
            'thankYou' => $form->thankYou(),
        ]);
    }
}
