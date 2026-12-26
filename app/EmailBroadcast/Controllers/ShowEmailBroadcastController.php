<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\EmailBroadcastAccess;
use App\EmailBroadcast\EmailBroadcastContent;
use App\EmailBroadcast\EmailBroadcastPage;
use App\EmailBroadcast\EmailBroadcastStatusEnum;
use App\EmailBroadcast\Exceptions\CouldNotFindEmailBroadcast;
use App\EmailBroadcast\Mail\MarketingMailer;
use App\EmailBroadcast\MarketingSender;
use App\EmailBroadcastRecipient\EmailBroadcastRecipientStatusEnum;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One broadcast. A draft is shown to be written, with the segments it
 * could go to. Once sending has begun it is shown with how it went and
 * the people it went to, a page at a time, narrowed to a status when
 * `status` is given.
 */
final class ShowEmailBroadcastController
{
    /**
     * @throws CouldNotFindEmailBroadcast
     */
    public function __invoke(Request $request): Response
    {
        $broadcast = EmailBroadcastAccess::broadcast($request);
        $status = EmailBroadcastRecipientStatusEnum::tryFrom($request->string('status')->toString());
        $hasBegun = ! in_array($broadcast->getStatus()->toEnum(), [EmailBroadcastStatusEnum::Draft, EmailBroadcastStatusEnum::Scheduled], true);

        return Inertia::render('broadcasts/show', [
            'broadcast' => EmailBroadcastPage::one($broadcast),
            'segments' => $hasBegun ? [] : EmailBroadcastPage::segments($broadcast->getTeamId()->toString()),
            'recipients' => $hasBegun ? EmailBroadcastPage::recipients($broadcast, $status) : null,
            'recipientStatus' => $status?->value,
            'mergeFields' => EmailBroadcastContent::MERGE_FIELDS,
            'fromAddress' => MarketingMailer::fromAddress(),
            'enabled' => config()->boolean('marketing.broadcasts.enabled'),
            'hasPostalAddress' => MarketingSender::hasPostalAddress(EmailBroadcastAccess::team($request)),
            'can' => ['manage' => EmailBroadcastAccess::canManage($request)],
        ]);
    }
}
