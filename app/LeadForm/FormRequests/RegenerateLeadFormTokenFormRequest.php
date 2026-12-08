<?php

declare(strict_types=1);

namespace App\LeadForm\FormRequests;

use App\Choice\ChoiceAccess;
use App\LeadForm\Actions\FindLeadForm;
use App\LeadForm\Actions\SaveLeadForm;
use App\LeadForm\Exceptions\CouldNotFindLeadForm;
use App\LeadForm\Properties\Token;
use App\Team\Exceptions\CouldNotViewTeam;
use Illuminate\Auth\Access\Response;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Gives the team's form a new address, so the old one stops working, such
 * as when spam starts arriving through it. Owners and admins only.
 */
final class RegenerateLeadFormTokenFormRequest extends FormRequest
{
    /**
     * @throws CouldNotViewTeam
     */
    public function authorize(): Response
    {
        return ChoiceAccess::authorize($this);
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [];
    }

    /**
     * @throws CouldNotViewTeam
     * @throws CouldNotFindLeadForm
     */
    public function process(): RedirectResponse
    {
        $form = FindLeadForm::forTeam(ChoiceAccess::team($this)->getId()->toString());

        if ($form->isNull()) {
            throw CouldNotFindLeadForm::notFound();
        }

        SaveLeadForm::fromLeadForm($form->setToken(Token::generate()));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('The form has a new address. The old one no longer works.')]);

        return back();
    }
}
