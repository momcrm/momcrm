<?php

declare(strict_types=1);

namespace App\EmailSequence\FormRequests;

use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailSequence\EmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\JsonResponse;

/**
 * A subject and body as the email will look in this team's name, with a
 * made-up person's details in the merge fields. It is how a step is looked
 * at as it is written; nothing is kept. Everyone in the team may look.
 */
final class PreviewEmailSequenceFormRequest extends FormRequest
{
    public EmailSequence $sequence;

    public function __construct()
    {
        parent::__construct();

        $this->sequence = EmailSequence::new();
    }

    /**
     * @throws CouldNotFindEmailSequence
     */
    public function authorize(): bool
    {
        $this->sequence = EmailSequenceAccess::sequence($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'subject' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:50000'],
        ];
    }

    public function process(): JsonResponse
    {
        $email = EmailBroadcastContent::of(
            $this->string('subject')->toString(),
            $this->string('body')->toString(),
            EmailBroadcastAccess::team($this),
            EmailBroadcastContent::samplePerson((string) $this->user()?->email),
            route('sequences.show', $this->sequence->getId()->toString()),
        );

        return response()->json(['subject' => $email->subject, 'html' => $email->html]);
    }
}
