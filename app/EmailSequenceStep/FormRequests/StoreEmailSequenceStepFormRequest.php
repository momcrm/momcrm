<?php

declare(strict_types=1);

namespace App\EmailSequenceStep\FormRequests;

use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use App\EmailSequenceStep\Actions\CreateEmailSequenceStep;
use App\EmailSequenceStep\Actions\FindEmailSequenceStep;
use App\EmailSequenceStep\EmailSequenceStep;
use App\EmailSequenceStep\Properties\Body;
use App\EmailSequenceStep\Properties\DelayMinutes;
use App\EmailSequenceStep\Properties\Subject;
use App\Shared\Types;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

/**
 * Adds an email to the end of a sequence. People who have not yet had the
 * email before it get this one in turn; people who already finished the
 * sequence do not. Owners and admins only.
 */
final class StoreEmailSequenceStepFormRequest extends FormRequest
{
    public EmailSequence $sequence;

    public function __construct()
    {
        parent::__construct();

        $this->sequence = EmailSequence::new();
    }

    /**
     * @throws CouldNotFindEmailSequence
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        $this->sequence = EmailSequenceAccess::sequence($this);
        EmailSequenceAccess::authorizeManaging($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            DelayMinutes::getNameForValidation() => DelayMinutes::getValidationRulesForCreate($this),
            Subject::getNameForValidation() => Subject::getValidationRulesForCreate($this),
            Body::getNameForValidation() => Body::getValidationRulesForCreate($this),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            DelayMinutes::getNameForValidation().'.*' => __('Say how long to wait, up to a year.'),
            Subject::getNameForValidation().'.required' => __('Give the email a subject.'),
            Body::getNameForValidation().'.required' => __('Write the email first.'),
        ];
    }

    public function process(): RedirectResponse
    {
        $validated = Types::stringKeyed($this->validated());
        $sequenceId = $this->sequence->getId()->toString();

        CreateEmailSequenceStep::fromEmailSequenceStep(
            EmailSequenceStep::new()
                ->setSequenceId($sequenceId)
                ->setTeamId($this->sequence->getTeamId())
                ->setPosition(FindEmailSequenceStep::countForSequence($sequenceId))
                ->setDelayMinutes($validated[DelayMinutes::getNameForValidation()] ?? 0)
                ->setSubject($validated[Subject::getNameForValidation()] ?? null)
                ->setBody($validated[Body::getNameForValidation()] ?? null),
        );

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Email added.')]);

        return back();
    }
}
