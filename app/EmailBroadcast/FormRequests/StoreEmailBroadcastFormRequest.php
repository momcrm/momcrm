<?php

declare(strict_types=1);

namespace App\EmailBroadcast\FormRequests;

use App\EmailBroadcast\Actions\CreateEmailBroadcast;
use App\EmailBroadcast\Actions\FindEmailBroadcast;
use App\EmailBroadcast\EmailBroadcast;
use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\Segment\Actions\FindSegment;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\RedirectResponse;

/**
 * Starts a draft and opens it to be written. With `copy` naming one of the
 * team's broadcasts, the draft starts as that one's subject, body, segment
 * and reply address, which is how an earlier email is used again. Answers
 * go to whoever starts it until they say otherwise. Owners and admins only.
 */
final class StoreEmailBroadcastFormRequest extends FormRequest
{
    public const string COPY = 'copy';

    /**
     * @throws AuthorizationException
     */
    public function authorize(): bool
    {
        EmailBroadcastAccess::authorizeManaging($this);

        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            self::COPY => ['nullable', 'uuid'],
        ];
    }

    public function process(): RedirectResponse
    {
        $teamId = (string) $this->user()?->current_team_id;
        $copied = FindEmailBroadcast::byIdForTeam($this->string(self::COPY)->toString() ?: null, $teamId);
        $draft = EmailBroadcast::new()
            ->setTeamId($teamId)
            ->setStatus(EmailBroadcastStatusEnum::Draft)
            ->setReplyTo($this->user()?->email)
            ->setCreatedBy($this->user()?->id);

        if ($copied->isNotNull()) {
            $draft
                ->setSubject($copied->getSubject()->toNullableString())
                ->setBody($copied->getBody()->toNullableString())
                ->setReplyTo($copied->getReplyTo()->toNullableString())
                // The segment it went to may have been deleted since.
                ->setSegmentId(FindSegment::byIdForTeam($copied->getSegmentId()->toNullableString(), $teamId)->getId()->toNullableString());
        }

        return to_route('broadcasts.show', CreateEmailBroadcast::fromEmailBroadcast($draft)->getId()->toString());
    }
}
