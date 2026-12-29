<?php

declare(strict_types=1);

namespace App\EmailSequence\Controllers;

use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailBroadcast\EmailBroadcastPage;
use App\EmailBroadcast\EmailFeedbackEnum;
use App\EmailBroadcast\Mail\MarketingMailer;
use App\EmailBroadcast\MarketingSender;
use App\EmailBroadcast\Ses\SesMarketing;
use App\EmailSequence\Actions\RunEmailSequence;
use App\EmailSequence\EmailSequenceAccess;
use App\EmailSequence\EmailSequencePage;
use App\EmailSequence\Exceptions\CouldNotFindEmailSequence;
use App\EmailSequenceMember\EmailSequenceMemberStatusEnum;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One sequence: its emails in order with how each has gone, the segments
 * its people could come from, and the people going through it, a page at
 * a time, narrowed when `status` is given: to a status, or to those with an
 * email that bounced or was reported as spam.
 */
final class ShowEmailSequenceController
{
    /**
     * @throws CouldNotFindEmailSequence
     */
    public function __invoke(Request $request): Response
    {
        $sequence = EmailSequenceAccess::sequence($request);
        $narrowTo = $request->string('status')->toString();
        $status = EmailSequenceMemberStatusEnum::tryFrom($narrowTo) ?? EmailFeedbackEnum::tryFrom($narrowTo);

        return Inertia::render('sequences/show', [
            'sequence' => EmailSequencePage::one($sequence),
            'segments' => EmailBroadcastPage::segments($sequence->getTeamId()->toString()),
            'members' => EmailSequencePage::members($sequence, $status),
            'memberStatus' => $status?->value,
            'reportsFeedback' => SesMarketing::reportsFeedback(),
            'mergeFields' => EmailBroadcastContent::MERGE_FIELDS,
            'fromAddress' => MarketingMailer::fromAddress(),
            'checkEvery' => RunEmailSequence::CHECK_EVERY,
            'enabled' => config()->boolean('marketing.broadcasts.enabled'),
            'hasPostalAddress' => MarketingSender::hasPostalAddress(EmailBroadcastAccess::team($request)),
            'can' => ['manage' => EmailSequenceAccess::canManage($request)],
        ]);
    }
}
