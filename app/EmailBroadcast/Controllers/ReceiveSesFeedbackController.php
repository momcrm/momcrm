<?php

declare(strict_types=1);

namespace App\EmailBroadcast\Controllers;

use App\EmailBroadcast\Ses\SesMarketing;
use App\EmailBroadcast\Ses\SnsMessage;
use App\EmailBroadcast\Ses\TakeSesFeedback;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Where Amazon SNS posts what SES reports about marketing emails: bounces
 * and spam complaints. Nobody is signed in. A message counts only when it
 * is about the topic this installation has set and Amazon signed it; anyone
 * else is told there is nothing here.
 */
final class ReceiveSesFeedbackController
{
    public function __invoke(Request $request): Response
    {
        $message = SnsMessage::fromBody($request->getContent());

        abort_unless($message->topicArn() !== '' && $message->topicArn() === SesMarketing::topicArn() && $message->isGenuine(), 404);

        match ($message->type()) {
            'SubscriptionConfirmation' => $message->confirmSubscription(),
            'Notification' => TakeSesFeedback::fromEvent($message->content()),
            default => null,
        };

        return response()->noContent();
    }
}
