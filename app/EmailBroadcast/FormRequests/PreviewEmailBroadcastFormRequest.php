<?php

declare(strict_types=1);

namespace App\EmailBroadcast\FormRequests;

use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use App\EmailBroadcast\Properties\Body;
use App\EmailBroadcast\Properties\Subject;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;

/**
 * A broadcast as its email will look, with a made-up person's details in
 * its merge fields. A subject or body sent along is shown in place of the
 * saved one, so a draft can be looked at before it is saved; nothing is
 * kept. Everyone in the team may look.
 */
final class PreviewEmailBroadcastFormRequest extends FormRequest
{
    public EmailBroadcast $broadcast;

    public function __construct()
    {
        parent::__construct();

        $this->broadcast = EmailBroadcast::new();
    }

    /**
     * @throws CouldNotFindEmailBroadcast
     */
    public function authorize(): bool
    {
        $this->broadcast = EmailBroadcastAccess::broadcast($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            Subject::getNameForValidation() => Subject::getValidationRulesForCreate($this),
            Body::getNameForValidation() => Body::getValidationRulesForCreate($this),
        ];
    }

    public function process(): JsonResponse
    {
        if ($this->has(Subject::getNameForValidation())) {
            $this->broadcast->setSubject($this->string(Subject::getNameForValidation())->toString());
        }

        if ($this->has(Body::getNameForValidation())) {
            $this->broadcast->setBody($this->string(Body::getNameForValidation())->toString());
        }

        $email = EmailBroadcastContent::for(
            $this->broadcast,
            EmailBroadcastAccess::team($this),
            EmailBroadcastContent::samplePerson((string) $this->user()?->email),
            route('broadcasts.show', $this->broadcast->getId()->toString()),
        );

        return response()->json(['subject' => $email->subject, 'html' => $email->html]);
    }
}
